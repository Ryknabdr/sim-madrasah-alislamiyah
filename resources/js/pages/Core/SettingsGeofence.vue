<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import L from 'leaflet';
import { LocateFixed, MapPin, QrCode, RotateCcw, Save } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { update as updateSchoolSettingsAction } from '@/actions/App/Core/Settings/Http/Controllers/AdminSettingsController';
import {
    AppAlert,
    AppBadge,
    AppButton,
    AppCard,
    AppInput,
    AppLayout,
    AppTextarea,
    FormField,
    PageHeader,
} from '@/components/design-system';
import type {
    SchoolSettingsData,
    SchoolSettingsFormData,
    SettingsGeofencePageProps,
} from '@/types';

const props = defineProps<SettingsGeofencePageProps>();

const form = useForm<SchoolSettingsFormData>({
    school_name: props.settings.school_name,
    npsn: props.settings.npsn,
    address: props.settings.address,
    email: props.settings.email,
    phone: props.settings.phone,
    visi: props.settings.visi,
    misi: props.settings.misi,
    school_latitude: props.settings.school_latitude,
    school_longitude: props.settings.school_longitude,
    geofence_radius_meters: props.settings.geofence_radius_meters,
    max_gps_accuracy_meters: props.settings.max_gps_accuracy_meters,
    check_in_time: props.settings.check_in_time,
    check_out_time: props.settings.check_out_time,
    gate_qr_token: props.settings.gate_qr_token,
    reason: '',
});

const mapContainer = ref<HTMLDivElement | null>(null);
const tileOfflineWarning = ref(false);
const locatingDevice = ref(false);
const deviceGeoNotice = ref<{ tone: 'info' | 'warning' | 'danger'; message: string } | null>(null);
const gateTokenNotice = ref<string | null>(null);

let mapInstance: L.Map | null = null;
let markerInstance: L.Marker | null = null;
let circleInstance: L.Circle | null = null;
let suppressMapSync = false;
let mapSyncTimer: ReturnType<typeof setTimeout> | null = null;

function formatCoordinate(value: number): string {
    const trimmed = value
        .toFixed(7)
        .replace(/(\.\d*?[1-9])0+$/, '$1')
        .replace(/\.0+$/, '');

    return trimmed === '-0' ? '0' : trimmed;
}

function parseCoordinatePair(): { lat: number; lng: number } | null {
    const rawLat = String(form.school_latitude ?? '').trim();
    const rawLng = String(form.school_longitude ?? '').trim();

    if (
        rawLat === '' ||
        rawLng === '' ||
        rawLat === '-' ||
        rawLng === '-' ||
        rawLat.endsWith('.') ||
        rawLng.endsWith('.')
    ) {
        return null;
    }

    const lat = Number(rawLat);
    const lng = Number(rawLng);

    if (
        !Number.isFinite(lat) ||
        !Number.isFinite(lng) ||
        lat < -90 ||
        lat > 90 ||
        lng < -180 ||
        lng > 180
    ) {
        return null;
    }

    return { lat, lng };
}

const parsedCoordinatePair = computed(() => parseCoordinatePair());

const coordinateDisplayText = computed(() => {
    const pair = parsedCoordinatePair.value;

    if (!pair) {
        return 'Koordinat belum lengkap / tidak valid';
    }

    return `${formatCoordinate(pair.lat)}, ${formatCoordinate(pair.lng)}`;
});

const isRadiusValid = computed<boolean>(() => {
    const raw = String(form.geofence_radius_meters ?? '').trim();

    if (raw === '') {
        return false;
    }

    const radius = Number(raw);

    return Number.isInteger(radius) && radius >= 10 && radius <= 5000;
});

const safeRadiusMeters = computed<number>(() => {
    const radius = Number(form.geofence_radius_meters);

    return Number.isFinite(radius) && radius >= 10
        ? Math.min(radius, 5000)
        : props.defaults.geofence_radius_meters;
});

const isAccuracyValid = computed<boolean>(() => {
    const raw = String(form.max_gps_accuracy_meters ?? '').trim();

    if (raw === '') {
        return false;
    }

    const accuracy = Number(raw);

    return Number.isInteger(accuracy) && accuracy >= 5 && accuracy <= 500;
});

const safeAccuracyMeters = computed<number>(() => {
    const accuracy = Number(form.max_gps_accuracy_meters);

    return Number.isFinite(accuracy) && accuracy >= 5
        ? Math.min(accuracy, 500)
        : props.defaults.max_gps_accuracy_meters;
});

function clearMapSyncTimer(): void {
    if (mapSyncTimer !== null) {
        window.clearTimeout(mapSyncTimer);
        mapSyncTimer = null;
    }
}

function createSchoolMarkerIcon(): L.DivIcon {
    return L.divIcon({
        className: '',
        html: '<div class="sim-map-pin" aria-label="Pin Titik Pusat Madrasah"></div>',
        iconSize: [28, 28],
        iconAnchor: [14, 14],
    });
}

function syncMapFromCoordinates(lat: number, lng: number, panToCenter = true): void {
    if (!mapInstance || !markerInstance || !circleInstance) {
        return;
    }

    const latLng: L.LatLngExpression = [lat, lng];

    markerInstance.setLatLng(latLng);
    circleInstance.setLatLng(latLng);
    circleInstance.setRadius(safeRadiusMeters.value);

    if (panToCenter) {
        mapInstance.panTo(latLng, { animate: true });
    }
}

function updateCoordinatesFromMap(lat: number, lng: number): void {
    suppressMapSync = true;
    clearMapSyncTimer();

    form.school_latitude = formatCoordinate(lat);
    form.school_longitude = formatCoordinate(lng);
    form.clearErrors('school_latitude', 'school_longitude');

    syncMapFromCoordinates(lat, lng, false);

    window.setTimeout(() => {
        suppressMapSync = false;
    }, 0);
}

onMounted(() => {
    if (!mapContainer.value) {
        return;
    }

    const initialPair = parseCoordinatePair();
    const initialLat = initialPair ? initialPair.lat : Number(props.defaults.school_latitude);
    const initialLng = initialPair ? initialPair.lng : Number(props.defaults.school_longitude);

    mapInstance = L.map(mapContainer.value, {
        center: [initialLat, initialLng],
        zoom: 17,
        scrollWheelZoom: false,
    });

    const osmTiles = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors',
    });

    osmTiles.on('tileerror', () => {
        tileOfflineWarning.value = true;
    });

    osmTiles.on('tileload', () => {
        tileOfflineWarning.value = false;
    });

    osmTiles.addTo(mapInstance);

    markerInstance = L.marker([initialLat, initialLng], {
        icon: createSchoolMarkerIcon(),
        draggable: true,
    }).addTo(mapInstance);

    circleInstance = L.circle([initialLat, initialLng], {
        radius: safeRadiusMeters.value,
        color: '#059669',
        fillColor: '#10b981',
        fillOpacity: 0.16,
        weight: 2,
    }).addTo(mapInstance);

    markerInstance.on('dragend', () => {
        const position = markerInstance?.getLatLng();

        if (position) {
            updateCoordinatesFromMap(position.lat, position.lng);
        }
    });

    mapInstance.on('click', (event: L.LeafletMouseEvent) => {
        updateCoordinatesFromMap(event.latlng.lat, event.latlng.lng);
    });
});

onBeforeUnmount(() => {
    clearMapSyncTimer();
    mapInstance?.remove();
    mapInstance = null;
    markerInstance = null;
    circleInstance = null;
});

watch([() => form.school_latitude, () => form.school_longitude], () => {
    if (suppressMapSync) {
        return;
    }

    clearMapSyncTimer();

    const pair = parseCoordinatePair();

    if (!pair) {
        return;
    }

    mapSyncTimer = window.setTimeout(() => {
        mapSyncTimer = null;
        syncMapFromCoordinates(pair.lat, pair.lng, true);
    }, 450);
});

watch(
    () => form.geofence_radius_meters,
    () => {
        if (circleInstance) {
            circleInstance.setRadius(safeRadiusMeters.value);
        }
    },
);

function syncFormFromSettings(latest: SchoolSettingsData): void {
    suppressMapSync = true;
    clearMapSyncTimer();

    form.school_name = latest.school_name;
    form.npsn = latest.npsn;
    form.address = latest.address;
    form.email = latest.email;
    form.phone = latest.phone;
    form.visi = latest.visi;
    form.misi = latest.misi;
    form.school_latitude = latest.school_latitude;
    form.school_longitude = latest.school_longitude;
    form.geofence_radius_meters = latest.geofence_radius_meters;
    form.max_gps_accuracy_meters = latest.max_gps_accuracy_meters;
    form.check_in_time = latest.check_in_time;
    form.check_out_time = latest.check_out_time;
    form.gate_qr_token = latest.gate_qr_token;
    form.reason = '';

    form.defaults({
        ...latest,
        reason: '',
    });

    const pair = parseCoordinatePair();

    if (pair) {
        syncMapFromCoordinates(pair.lat, pair.lng, true);
    }

    window.setTimeout(() => {
        suppressMapSync = false;
    }, 0);
}

watch(
    () => props.settings,
    (latest) => {
        syncFormFromSettings(latest);
    },
    { deep: true },
);

function useBrowserLocation(): void {
    deviceGeoNotice.value = null;

    if (!('geolocation' in navigator)) {
        deviceGeoNotice.value = {
            tone: 'warning',
            message:
                'Browser tidak mendukung Geolocation API. Silakan klik titik peta atau isi koordinat manual.',
        };

        return;
    }

    locatingDevice.value = true;

    navigator.geolocation.getCurrentPosition(
        (position) => {
            locatingDevice.value = false;
            const lat = Number(position.coords.latitude.toFixed(7));
            const lng = Number(position.coords.longitude.toFixed(7));
            updateCoordinatesFromMap(lat, lng);
            mapInstance?.setView([lat, lng], 18);
            deviceGeoNotice.value = {
                tone: 'info',
                message: `Koordinat perangkat diambil (${formatCoordinate(lat)}, ${formatCoordinate(lng)}, akurasi ±${Math.round(position.coords.accuracy)} m). Klik Simpan Konfigurasi untuk menerapkan.`,
            };
        },
        () => {
            locatingDevice.value = false;
            deviceGeoNotice.value = {
                tone: 'warning',
                message:
                    'Izin lokasi ditolak atau sinyal GPS gagal dibaca (pastikan HTTPS aktif). Anda tetap bisa menggeser pin pada peta.',
            };
        },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 },
    );
}

function resetGeofenceDefaults(): void {
    suppressMapSync = true;
    clearMapSyncTimer();

    form.school_latitude = props.defaults.school_latitude;
    form.school_longitude = props.defaults.school_longitude;
    form.geofence_radius_meters = props.defaults.geofence_radius_meters;
    form.max_gps_accuracy_meters = props.defaults.max_gps_accuracy_meters;
    form.check_in_time = props.defaults.check_in_time;
    form.check_out_time = props.defaults.check_out_time;
    form.clearErrors(
        'school_latitude',
        'school_longitude',
        'geofence_radius_meters',
        'max_gps_accuracy_meters',
        'check_in_time',
        'check_out_time',
    );

    const defaultLat = Number(props.defaults.school_latitude);
    const defaultLng = Number(props.defaults.school_longitude);

    syncMapFromCoordinates(defaultLat, defaultLng, false);
    mapInstance?.setView([defaultLat, defaultLng], 17);

    deviceGeoNotice.value = {
        tone: 'info',
        message:
            'Titik pusat, radius, akurasi GPS, dan jam operasional dikembalikan ke nilai acuan resmi madrasah (Token QR gerbang tetap dipertahankan). Klik Simpan Konfigurasi untuk menyimpan.',
    };

    window.setTimeout(() => {
        suppressMapSync = false;
    }, 0);
}

function regenerateGateQrToken(): void {
    const alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    const randomBytes = new Uint8Array(6);
    window.crypto.getRandomValues(randomBytes);

    let suffix = '';
    for (const byte of randomBytes) {
        suffix += alphabet[byte % alphabet.length];
    }

    form.gate_qr_token = `GATE-MA-${suffix}`;
    form.clearErrors('gate_qr_token');
    gateTokenNotice.value = `Token sementara ${form.gate_qr_token} siap dipakai. Klik Simpan Konfigurasi di kanan bawah untuk menyimpan.`;
}

function submitSettings(): void {
    form.submit(updateSchoolSettingsAction(), {
        preserveScroll: true,
        onSuccess: () => {
            syncFormFromSettings(props.settings);
            deviceGeoNotice.value = null;
            gateTokenNotice.value = null;
        },
    });
}
</script>

<template>
    <Head title="Profil Madrasah & Geofencing GPS" />

    <AppLayout breadcrumb="Profil & Geofencing GPS">
        <PageHeader
            title="Profil Madrasah & Konfigurasi Geofencing GPS"
            subtitle="Kelola identitas resmi madrasah, jam operasional presensi WIB, token QR gerbang, dan titik pusat geofencing OpenStreetMap."
        >
            <template #actions>
                <AppBadge :tone="isRadiusValid ? 'emerald' : 'amber'">
                    Radius: {{ isRadiusValid ? `${safeRadiusMeters} m` : 'Belum valid' }}
                </AppBadge>
                <AppBadge :tone="isAccuracyValid ? 'slate' : 'amber'">
                    Akurasi Maks:
                    <template v-if="isAccuracyValid">&le; {{ safeAccuracyMeters }} m</template>
                    <template v-else>Belum valid</template>
                </AppBadge>
                <AppBadge v-if="lastUpdated.at" tone="blue">
                    Diperbarui {{ lastUpdated.at }} WIB
                </AppBadge>
            </template>
        </PageHeader>

        <AppAlert tone="info">
            Seluruh perubahan pada halaman ini langsung memengaruhi validasi GPS server-side
            (<strong>rumus Haversine</strong>) dan tercatat otomatis ke
            <strong>Audit Log</strong> sistem.
            <span v-if="lastUpdated.by">
                Pembaruan terakhir oleh
                <strong>{{ lastUpdated.by }}</strong>{{ lastUpdated.by.endsWith('.') ? '' : '.' }}
            </span>
        </AppAlert>

        <form class="flex flex-col gap-5" novalidate @submit.prevent="submitSettings">
            <div class="split-7-5 items-start">
                <div class="flex flex-col gap-5">
                    <AppCard
                        title="Identitas Resmi Madrasah"
                        subtitle="Tampil pada header portal login, kop PDF, dan halaman informasi publik madrasah."
                    >
                        <div class="flex flex-col gap-4">
                            <div class="grid-2">
                                <FormField
                                    label="Nama Madrasah"
                                    for="setting-school-name"
                                    :error="form.errors.school_name"
                                    required
                                >
                                    <AppInput
                                        id="setting-school-name"
                                        v-model="form.school_name"
                                        type="text"
                                        placeholder="MA Al-Islamiyah Danawarih"
                                        :has-error="Boolean(form.errors.school_name)"
                                    />
                                </FormField>

                                <FormField
                                    label="NPSN Madrasah"
                                    for="setting-npsn"
                                    :error="form.errors.npsn"
                                    required
                                >
                                    <AppInput
                                        id="setting-npsn"
                                        v-model="form.npsn"
                                        type="text"
                                        placeholder="20364512"
                                        :has-error="Boolean(form.errors.npsn)"
                                    />
                                </FormField>
                            </div>

                            <div class="grid-2">
                                <FormField
                                    label="Email Resmi Madrasah"
                                    for="setting-email"
                                    :error="form.errors.email"
                                    required
                                >
                                    <AppInput
                                        id="setting-email"
                                        v-model="form.email"
                                        type="email"
                                        placeholder="info@maalislamiyah.sch.id"
                                        :has-error="Boolean(form.errors.email)"
                                    />
                                </FormField>

                                <FormField
                                    label="Nomor Telepon"
                                    for="setting-phone"
                                    :error="form.errors.phone"
                                    required
                                >
                                    <AppInput
                                        id="setting-phone"
                                        v-model="form.phone"
                                        type="tel"
                                        autocomplete="tel"
                                        placeholder="(0283) 3466102"
                                        :has-error="Boolean(form.errors.phone)"
                                    />
                                </FormField>
                            </div>

                            <FormField
                                label="Alamat Lengkap Madrasah"
                                for="setting-address"
                                :error="form.errors.address"
                                required
                            >
                                <AppTextarea
                                    id="setting-address"
                                    v-model="form.address"
                                    :rows="3"
                                    placeholder="Alamat lengkap jalan, RT/RW, desa, kecamatan, kabupaten"
                                    :has-error="Boolean(form.errors.address)"
                                />
                            </FormField>

                            <FormField
                                label="Visi Madrasah"
                                for="setting-visi"
                                :error="form.errors.visi"
                                required
                            >
                                <AppTextarea
                                    id="setting-visi"
                                    v-model="form.visi"
                                    :rows="2"
                                    placeholder="Visi resmi madrasah"
                                    :has-error="Boolean(form.errors.visi)"
                                />
                            </FormField>

                            <FormField
                                label="Misi Madrasah"
                                for="setting-misi"
                                :error="form.errors.misi"
                                required
                            >
                                <AppTextarea
                                    id="setting-misi"
                                    v-model="form.misi"
                                    :rows="3"
                                    placeholder="Misi resmi madrasah"
                                    :has-error="Boolean(form.errors.misi)"
                                />
                            </FormField>
                        </div>
                    </AppCard>

                    <AppCard
                        title="Jam Operasional & Token QR Gerbang"
                        subtitle="Menentukan batas keterlambatan masuk, pembukaan presensi pulang, dan kode QR gerbang mandiri."
                    >
                        <div class="flex flex-col gap-4">
                            <div class="grid-2">
                                <FormField
                                    label="Jam Batas Masuk (WIB)"
                                    for="setting-check-in"
                                    hint="Presensi di atas jam ini otomatis berstatus Terlambat."
                                    :error="form.errors.check_in_time"
                                    required
                                >
                                    <AppInput
                                        id="setting-check-in"
                                        v-model="form.check_in_time"
                                        type="time"
                                        :has-error="Boolean(form.errors.check_in_time)"
                                    />
                                </FormField>

                                <FormField
                                    label="Jam Mulai Pulang (WIB)"
                                    for="setting-check-out"
                                    hint="Harus lebih akhir dari jam masuk."
                                    :error="form.errors.check_out_time"
                                    required
                                >
                                    <AppInput
                                        id="setting-check-out"
                                        v-model="form.check_out_time"
                                        type="time"
                                        :has-error="Boolean(form.errors.check_out_time)"
                                    />
                                </FormField>
                            </div>

                            <FormField
                                label="Token QR Gerbang Madrasah"
                                for="setting-gate-qr"
                                hint="Digunakan pada Tab Scan QR Mandiri di gerbang sekolah."
                                :error="form.errors.gate_qr_token"
                                required
                            >
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                    <div class="min-w-0 flex-1">
                                        <AppInput
                                            id="setting-gate-qr"
                                            v-model="form.gate_qr_token"
                                            type="text"
                                            placeholder="GATE-MA-DANAWARIH"
                                            :has-error="Boolean(form.errors.gate_qr_token)"
                                        />
                                    </div>
                                    <AppButton
                                        type="button"
                                        variant="outline"
                                        size="md"
                                        @click="regenerateGateQrToken"
                                    >
                                        <QrCode class="h-4 w-4" aria-hidden="true" />
                                        <span>Acak Token</span>
                                    </AppButton>
                                </div>

                                <AppAlert v-if="gateTokenNotice" tone="info" class="mt-2">
                                    {{ gateTokenNotice }}
                                </AppAlert>
                            </FormField>
                        </div>
                    </AppCard>
                </div>

                <div class="flex flex-col gap-5">
                    <AppCard
                        title="Peta Lokasi & Radius Geofencing"
                        subtitle="Klik titik peta atau geser pin hijau untuk mengatur koordinat pusat madrasah."
                    >
                        <template #actions>
                            <AppBadge :tone="parsedCoordinatePair ? 'emerald' : 'amber'">
                                <MapPin class="h-3.5 w-3.5" aria-hidden="true" />
                                <span>{{ coordinateDisplayText }}</span>
                            </AppBadge>
                        </template>

                        <div class="flex flex-col gap-4">
                            <AppAlert v-if="tileOfflineWarning" tone="warning">
                                Tile peta OpenStreetMap sedang lambat atau offline. Anda tetap dapat
                                mengisi koordinat dan radius secara akurat melalui kolom angka di
                                bawah.
                            </AppAlert>

                            <AppAlert v-if="deviceGeoNotice" :tone="deviceGeoNotice.tone">
                                {{ deviceGeoNotice.message }}
                            </AppAlert>

                            <div
                                ref="mapContainer"
                                class="z-0 h-[300px] w-full rounded-lg border border-slate-200 bg-slate-100 sm:h-[340px]"
                            />

                            <div
                                class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-600"
                            >
                                <span>
                                    Titik Pusat:
                                    <strong class="font-mono text-slate-800">
                                        {{ coordinateDisplayText }}
                                    </strong>
                                </span>
                                <span>
                                    Zona Sah:
                                    <strong
                                        :class="
                                            isRadiusValid ? 'text-emerald-700' : 'text-amber-700'
                                        "
                                        >{{
                                            isRadiusValid
                                                ? `${safeRadiusMeters} m`
                                                : 'Belum valid (10–5000 m)'
                                        }}</strong
                                    >
                                    &bull; Akurasi:
                                    <strong
                                        :class="
                                            isAccuracyValid ? 'text-slate-800' : 'text-amber-700'
                                        "
                                        ><template v-if="isAccuracyValid"
                                            >&le; {{ safeAccuracyMeters }} m</template
                                        ><template v-else>Belum valid (5–500 m)</template></strong
                                    >
                                </span>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <AppButton
                                    type="button"
                                    variant="secondary"
                                    size="sm"
                                    :loading="locatingDevice"
                                    @click="useBrowserLocation"
                                >
                                    <LocateFixed class="h-3.5 w-3.5" aria-hidden="true" />
                                    <span>Gunakan Lokasi Perangkat</span>
                                </AppButton>

                                <AppButton
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="resetGeofenceDefaults"
                                >
                                    <RotateCcw class="h-3.5 w-3.5" aria-hidden="true" />
                                    <span>Reset Titik Default</span>
                                </AppButton>
                            </div>

                            <div class="grid-2">
                                <FormField
                                    label="Latitude (Lintang)"
                                    for="setting-latitude"
                                    :error="form.errors.school_latitude"
                                    required
                                >
                                    <AppInput
                                        id="setting-latitude"
                                        v-model="form.school_latitude"
                                        type="text"
                                        inputmode="decimal"
                                        placeholder="-7.073237"
                                        :has-error="Boolean(form.errors.school_latitude)"
                                    />
                                </FormField>

                                <FormField
                                    label="Longitude (Bujur)"
                                    for="setting-longitude"
                                    :error="form.errors.school_longitude"
                                    required
                                >
                                    <AppInput
                                        id="setting-longitude"
                                        v-model="form.school_longitude"
                                        type="text"
                                        inputmode="decimal"
                                        placeholder="109.131516"
                                        :has-error="Boolean(form.errors.school_longitude)"
                                    />
                                </FormField>
                            </div>

                            <div class="grid-2">
                                <FormField
                                    label="Radius Geofencing (meter)"
                                    for="setting-radius"
                                    hint="Bawaan resmi: 100 m (10–5000 m)."
                                    :error="form.errors.geofence_radius_meters"
                                    required
                                >
                                    <AppInput
                                        id="setting-radius"
                                        v-model="form.geofence_radius_meters"
                                        type="number"
                                        :min="10"
                                        :max="5000"
                                        :step="1"
                                        :has-error="Boolean(form.errors.geofence_radius_meters)"
                                    />
                                </FormField>

                                <FormField
                                    label="Batas Akurasi GPS (meter)"
                                    for="setting-accuracy"
                                    hint="Bawaan resmi: 50 m (5–500 m)."
                                    :error="form.errors.max_gps_accuracy_meters"
                                    required
                                >
                                    <AppInput
                                        id="setting-accuracy"
                                        v-model="form.max_gps_accuracy_meters"
                                        type="number"
                                        :min="5"
                                        :max="500"
                                        :step="1"
                                        :has-error="Boolean(form.errors.max_gps_accuracy_meters)"
                                    />
                                </FormField>
                            </div>

                            <FormField
                                label="Catatan / Alasan Perubahan (Audit Log)"
                                for="setting-reason"
                                hint="Opsional — dicatat ke audit_logs saat konfigurasi diubah."
                                :error="form.errors.reason"
                            >
                                <AppInput
                                    id="setting-reason"
                                    v-model="form.reason"
                                    type="text"
                                    placeholder="Contoh: Kalibrasi titik tengah halaman upacara"
                                    :has-error="Boolean(form.errors.reason)"
                                />
                            </FormField>
                        </div>

                        <template #footer>
                            <div class="flex flex-wrap items-center justify-end gap-2.5">
                                <AppButton
                                    type="submit"
                                    variant="primary"
                                    :loading="form.processing"
                                >
                                    <Save class="h-4 w-4" aria-hidden="true" />
                                    <span>Simpan Konfigurasi</span>
                                </AppButton>
                            </div>
                        </template>
                    </AppCard>
                </div>
            </div>
        </form>
    </AppLayout>
</template>
