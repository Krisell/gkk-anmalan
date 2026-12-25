<template>
  <div class="container mx-auto max-w-3xl px-4 sm:px-6">
    <Breadcrumbs class="mb-6" :title="news ? 'Redigera nyhet' : 'Ny nyhet'" />
    <input
      placeholder="Nyhetens titel"
      class="appearance-none rounded-md relative block w-full px-3 py-2 mb-4 border border-gray-300 placeholder-gray-500 text-gray-900 focus:outline-hidden focus:border-gkk focus:ring-gkk focus:z-10 sm:text-sm sm:leading-5"
      v-model="title"
    />
    <input
      placeholder="Datum som visas (lämna tomt om du vill använda dagens datum)"
      class="appearance-none rounded-md relative block w-full px-3 py-2 mb-4 border border-gray-300 placeholder-gray-500 text-gray-900 focus:outline-hidden focus:border-gkk focus:ring-gkk focus:z-10 sm:text-sm sm:leading-5"
      v-model="published_at_date"
    />

    <input v-if="news" id="news-content" :value="news.body" type="hidden" name="content" />
    <input v-if="!news" id="news-content" type="hidden" name="content" />
    <trix-editor
      ref="editor"
      @trix-change="change"
      class="bg-white trix-content"
      style="min-height: 300px"
      placeholder="Nyhetens text ..."
      input="news-content"
    ></trix-editor>

    <Button v-if="!news" class="mt-2" :disabled="uploads > 0" @click="create">
      {{ uploads ? 'Laddar upp …' : 'Skapa nyhet' }}
    </Button>
    <Button v-if="news" class="mt-2" :disabled="uploads > 0" @click="update">
      {{ uploads ? 'Laddar upp …' : 'Uppdatera nyhet' }}
    </Button>
    <Button v-if="news" type="secondary" class="mt-2 ml-2" @click="$refs.deleteModal.show()"> Radera nyhet </Button>

    <Modal v-if="news" ref="deleteModal" :title="`Är du säker på att du vill radera ${news.title}?`">
      <template #footer="{ close }">
        <div class="flex gap-2 items-center justify-center mt-4">
          <Button type="secondary" @click="close">Nej</Button>
          <Button type="danger" @click="deleteNews">Radera</Button>
        </div>
      </template>
    </Modal>
  </div>
</template>

<script>
import Breadcrumbs from '@/components/ui/Breadcrumbs.vue'
import FirebaseFileUpload from '@/modules/FirebaseFileUpload.js'
import Button from '@/components/ui/Button.vue'
import Modal from '@/components/ui/Modal.vue'
import { router } from '@inertiajs/vue3'
import { showNotSaved } from '@/modules/failedRequests.js'
import { loadTrix } from '@/modules/trix.js'

export default {
  components: { Breadcrumbs, Button, Modal },
  props: ['news'],
  data() {
    return {
      title: '',
      body: '',
      published_at_date: '',
      // The number of files being uploaded. The news would be saved without them.
      uploads: 0,
    }
  },
  mounted() {
    loadTrix()

    if (this.news) {
      this.title = this.news.title
      this.body = this.news.body
      this.published_at_date = this.news.published_at_date
    }

    this.$refs.editor.addEventListener('trix-attachment-add', async (event) => {
      const file = event.attachment.file

      if (!file) {
        return
      }

      const extension = file.name.split('.')[file.name.split('.').length - 1]

      ;[10, 20, 30, 40, 50, 60, 70, 80, 90].forEach((progress) => {
        window.setTimeout(() => {
          event.attachment.setUploadProgress(progress)
        }, progress * 10)
      })

      this.uploads++
      try {
        const url = await FirebaseFileUpload.upload(file, extension)
        event.attachment.setAttributes({ url: url, href: url })
      } catch (error) {
        // Otherwise the file still looks attached, but is missing from the news once saved.
        event.attachment.remove()
        throw error
      } finally {
        this.uploads--
      }
    })
  },
  methods: {
    change(event) {
      const html = event.target.value
      this.body = html
    },
    create() {
      this.save('/admin/news')
    },
    update() {
      this.save(`/admin/news/${this.news.id}`)
    },
    save(url) {
      router.post(
        url,
        { title: this.title, body: this.body, published_at_date: this.published_at_date },
        { onError: showNotSaved },
      )
    },
    deleteNews() {
      router.delete(`/admin/news/${this.news.id}`)
    },
  },
}
</script>
