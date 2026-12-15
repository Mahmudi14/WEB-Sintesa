<div class="ai-row-actions" role="group" aria-label="Aksi data">

    <a class="ai-action-btn ai-action-detail" x-bind:href="item.detail_url ?? item.url" title="Lihat Detail"
        aria-label="Lihat Detail">

        <x-icon name="eye" />

    </a>

    <a class="ai-action-btn ai-action-edit" x-bind:href="item.edit_url || null"
        x-bind:aria-disabled="(!item.edit_url).toString()" x-bind:tabindex="item.edit_url ? 0 : -1" x-bind:title="item.edit_url
            ? 'Edit Data'
            : 'Data harus diaktifkan kembali sebelum diedit'" aria-label="Edit Data">

        <x-icon name="edit" />

    </a>

    <form method="POST" x-bind:action="item.destroy_url" x-on:submit="$store.ui.confirmForm($event, {
            type: 'danger',
            title: 'Hapus data?',
            message: 'Data ' + item.name + ' beserta informasi terkait akan dihapus secara permanen.',
            confirmText: 'Hapus Data',
            cancelText: 'Batal'
        })">

        @csrf
        @method('DELETE')

        <template x-if="item.revision != null">

            <input type="hidden" name="revision" x-bind:value="item.revision">

        </template>

        <button class="ai-action-btn ai-action-delete" type="submit" title="Hapus Data" aria-label="Hapus Data">

            <x-icon name="trash" />

        </button>

    </form>

</div>