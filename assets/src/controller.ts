/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

import { Controller } from '@hotwired/stimulus';
import Sortable from 'sortablejs';
import './style.css';

export default class extends Controller {
    static targets = ['uploaded', 'uploadable', 'uploadableRemoveBtn', 'filePosition'];
    declare readonly uploadedTarget: HTMLElement;
    declare readonly uploadableRemoveBtnTargets: HTMLElement[];
    declare readonly filePositionTargets: HTMLInputElement[];

    static values = {
        sortable: Boolean,
    };
    declare readonly sortableValue: boolean;

    async initialize() {
        this.uploadableRemoveBtnTargets.forEach(element => this.uploadableRemoveBtnTargetsConnected(element))

        if (this.sortableValue) {
            new Sortable(this.uploadedTarget, {
                draggable: '.smol-uploader__draggable',
                onEnd: () => {
                    this.recalculatePositions();
                }
            });

            this.recalculatePositions();
        }
    }

    uploadableRemoveBtnTargetsConnected(element: HTMLElement) {
        element.hidden = false
    }

    removeItem(event: Event) {
        if (!event.currentTarget) return;

        (event.currentTarget as HTMLElement).closest<HTMLElement>('[data-smol--uploader-bundle--uploader-target="uploadable"]')?.remove();
    }

    filePositionTargetsConnected() {
        this.recalculatePositions();
    }

    filePositionTargetsDisconnected() {
        this.recalculatePositions();
    }

    recalculatePositions() {
        let position = 0;
        for (const item of this.filePositionTargets) {
            item.value = String(position);
            position++;
        }
    }
}
