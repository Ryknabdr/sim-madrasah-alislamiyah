import js from '@eslint/js';
import skipFormatting from '@vue/eslint-config-prettier/skip-formatting';
import {
    defineConfigWithVueTs,
    vueTsConfigs,
} from '@vue/eslint-config-typescript';
import pluginVue from 'eslint-plugin-vue';
import globals from 'globals';

export default defineConfigWithVueTs(
    {
        name: 'app/files-to-lint',
        files: ['**/*.{ts,mts,tsx,vue}'],
    },
    {
        name: 'app/files-to-ignore',
        ignores: [
            'vendor/**',
            'node_modules/**',
            'public/**',
            'bootstrap/ssr/**',
            'resources/js/actions/**',
            'resources/js/routes/**',
            'resources/js/wayfinder/**',
        ],
    },
    {
        languageOptions: {
            globals: {
                ...globals.browser,
            },
        },
    },
    js.configs.recommended,
    ...pluginVue.configs['flat/essential'],
    vueTsConfigs.recommended,
    {
        rules: {
            'no-alert': 'error',
            'vue/multi-word-component-names': 'off',
            'vue/no-restricted-syntax': [
                'error',
                {
                    selector:
                        'CallExpression[callee.name=/^(alert|confirm|prompt)$/]',
                    message:
                        'Dilarang memakai alert()/confirm()/prompt() di template Vue; gunakan ConfirmDialog atau AppToast.',
                },
                {
                    selector:
                        'MemberExpression[object.name="window"][property.name=/^(alert|confirm|prompt)$/]',
                    message:
                        'Dilarang memakai window.alert/window.confirm/window.prompt; gunakan ConfirmDialog atau AppToast.',
                },
            ],
        },
    },
    {
        name: 'app/design-system-import-guardrails',
        files: ['resources/js/**/*.{ts,mts,tsx,vue}'],
        ignores: [
            'resources/js/components/design-system/**',
            'resources/js/actions/**',
            'resources/js/routes/**',
            'resources/js/wayfinder/**',
        ],
        rules: {
            'no-restricted-imports': [
                'error',
                {
                    paths: [
                        {
                            name: 'reka-ui',
                            message:
                                'Gunakan AppModal atau ConfirmDialog dari @/components/design-system, jangan impor reka-ui langsung.',
                        },
                    ],
                    patterns: [
                        {
                            group: ['reka-ui/*'],
                            message:
                                'Gunakan AppModal atau ConfirmDialog dari @/components/design-system, jangan impor submodul reka-ui langsung.',
                        },
                    ],
                },
            ],
        },
    },
    {
        name: 'app/design-system-guardrails',
        files: ['resources/js/pages/**/*.vue', 'resources/js/components/**/*.vue'],
        ignores: ['resources/js/components/design-system/**'],
        rules: {
            'vue/no-restricted-html-elements': [
                'error',
                {
                    element: ['button', 'input', 'select', 'textarea', 'table', 'label'],
                    message:
                        'Gunakan komponen resmi dari @/components/design-system (AppButton, AppInput, AppCheckbox, AppSelect, AppTextarea, DataTable, FormField, AppLabel) alih-alih elemen HTML mentah.',
                },
            ],
        },
    },
    skipFormatting,
);
