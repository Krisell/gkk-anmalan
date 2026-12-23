<template>
  <AppWindow :title="file.name" @close="$emit('close')">
    <template #actions>
      <Button v-if="canShare" @click="share">Spara eller dela</Button>
    </template>
    <div class="p-4"><PdfViewer :url="url" /></div>
  </AppWindow>
</template>

<script setup>
import { onUnmounted } from 'vue'
import AppWindow from './AppWindow.vue'
import Button from './Button.vue'
import PdfViewer from './PdfViewer.vue'

const { file } = defineProps({ file: { type: File, required: true } })
defineEmits(['close'])

const url = URL.createObjectURL(file)
onUnmounted(() => URL.revokeObjectURL(url))

const canShare = navigator.canShare?.({ files: [file] })

async function share() {
  try {
    await navigator.share({ files: [file] })
  } catch (error) {
    // The member closed the phone's menu without choosing anything.
    if (error.name !== 'AbortError') {
      throw error
    }
  }
}
</script>
