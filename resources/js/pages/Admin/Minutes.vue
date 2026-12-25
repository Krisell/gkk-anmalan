<template>
  <div class="container mx-auto max-w-3xl px-4 sm:px-6">
    <Breadcrumbs class="mb-6" title="Admin - Protokoll">
      <Button @click="$inertia.visit('/admin/minutes/new')"><i class="fa fa-plus mr-2"></i>Nytt protokoll</Button>
    </Breadcrumbs>

    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
      <div v-if="items.length === 0" class="px-6 py-6 text-center text-sm text-gray-500">Inga protokoll ännu.</div>
      <div
        v-for="item in items"
        :key="item.id"
        class="flex flex-wrap items-center gap-x-2 gap-y-3 border-b border-gray-200 px-4 py-4 last:border-b-0 sm:gap-3 sm:px-6 sm:py-3"
      >
        <Link :href="`/admin/minutes/${item.id}`" class="min-w-0 flex-1 basis-[calc(100%-4rem)] sm:basis-0">
          <div class="text-sm font-medium text-gray-900"><i class="fa fa-book mr-3"></i>{{ title(item) }}</div>
          <div class="text-xs text-gray-500 mt-1">
            {{ item.date }}
            <span class="ml-2 rounded-full px-2 py-0.5 font-medium" :class="statuses[item.status].class">
              {{ statuses[item.status].label }}
            </span>
          </div>
        </Link>
        <Button class="order-1" type="secondary" @click="newTab().open(`/admin/minutes/${item.id}/print`)">
          <i class="fa fa-print mr-2"></i>Skriv ut
        </Button>
        <Button
          v-if="item.kind !== 'annual'"
          class="order-1"
          type="secondary"
          @click="$inertia.visit(`/admin/minutes/new?copy=${item.id}`)"
        >
          <i class="fa fa-files-o mr-2"></i>Kopiera
        </Button>
        <Button class="order-1" @click="$inertia.visit(`/admin/minutes/${item.id}`)">Redigera</Button>
        <button
          v-tooltip="'Radera'"
          class="cursor-pointer px-2 py-1 text-gkk-light hover:text-gkk sm:order-1 sm:p-0"
          aria-label="Radera"
          @click="confirmDelete(item)"
        >
          <i class="fa fa-trash-o text-lg"></i>
        </button>
      </div>
    </div>

    <Modal ref="deleteModal" :title="`Radera ${selected && title(selected)}?`">
      <template #footer="{ close }">
        <div class="flex gap-2 items-center justify-center mt-4">
          <Button type="secondary" @click="close">Nej</Button>
          <Button type="danger" @click="destroy(close)">Ja, radera</Button>
        </div>
      </template>
    </Modal>
  </div>
</template>

<script>
import { Link } from '@inertiajs/vue3'
import axios from 'axios'
import Breadcrumbs from '@/components/ui/Breadcrumbs.vue'
import Button from '@/components/ui/Button.vue'
import Modal from '@/components/ui/Modal.vue'
import { newTab } from '@/modules/installedApp.js'

export default {
  components: { Link, Breadcrumbs, Button, Modal },
  props: ['minutes'],
  data() {
    return {
      items: [...this.minutes],
      selected: null,
      statuses: {
        draft: { label: 'Utkast', class: 'bg-gray-100 text-gray-600' },
        review: { label: 'Väntar på justering', class: 'bg-blue-50 text-blue-700' },
        changes_requested: { label: 'Ändringar önskas', class: 'bg-amber-50 text-amber-800' },
        approved: { label: 'Justerat', class: 'bg-green-50 text-green-700' },
        published: { label: 'Publicerat', class: 'bg-green-100 text-green-800' },
      },
      window,
    }
  },
  methods: {
    newTab,
    title(item) {
      return item.kind === 'annual' ? `Årsmöte ${item.year}` : `${item.meeting_type} ${item.number}, ${item.year}`
    },
    confirmDelete(item) {
      this.selected = item
      this.$refs.deleteModal.show()
    },
    destroy(close) {
      axios.delete(`/admin/minutes/${this.selected.id}`).then(() => {
        this.items = this.items.filter((item) => item.id !== this.selected.id)
        close()
      })
    },
  },
}
</script>
