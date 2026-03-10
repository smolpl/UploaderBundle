/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

import {dirname, resolve} from 'node:path'
import {fileURLToPath} from 'node:url'
import {defineConfig} from 'vite'

const __dirname = dirname(fileURLToPath(import.meta.url))

export default defineConfig({
    build: {
        lib: {
            entry: {
                'controller': resolve(__dirname, 'src/controller.ts'),
            },
            name: 'SmolUploaderController',
        },
        rollupOptions: {
            external: [
                '@hotwired/stimulus',
            ],
            output: {
                globals: {
                    '@hotwired/stimulus': 'stimulus'
                }
            }
        }
    },
})
