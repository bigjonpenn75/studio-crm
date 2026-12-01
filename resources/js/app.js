// Alpine is bundled with Livewire; register our components before it starts.
document.addEventListener('alpine:init', () => {
    /**
     * Drag-and-drop file picker for a Livewire `wire:model` file input.
     * The real <input type="file"> stays in the DOM (hidden); we just drive it.
     */
    Alpine.data('dropzone', () => ({
        over: false,
        file: null,

        choose(input) { input.click(); },
        changed(input) { this.file = input.files[0] ?? null; },
        drop(event, input) {
            this.over = false;
            const files = event.dataTransfer?.files;
            if (!files || !files.length) return;
            input.files = files;
            input.dispatchEvent(new Event('change', { bubbles: true }));
            this.file = files[0];
        },
        clear(input) { input.value = ''; this.file = null; input.dispatchEvent(new Event('change', { bubbles: true })); },
        size(bytes) { return bytes > 1048576 ? (bytes / 1048576).toFixed(1) + ' MB' : Math.round(bytes / 1024) + ' KB'; },
    }));
});
