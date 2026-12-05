import js from '@eslint/js';
import globals from 'globals';

export default [
  {
    ignores: ['vendor/', 'public/', 'var/', 'temp/', 'packages/*/Resources/Public/'],
  },
  js.configs.recommended,
  {
    files: ['packages/*/Resources/Private/Assets/Js/**/*.js'],
    languageOptions: {
      globals: globals.browser,
    },
  },
  {
    files: ['*.js', 'build/**/*.js', 'tools/**/*.js'],
    languageOptions: {
      globals: globals.node,
    },
  },
];
