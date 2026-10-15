<script setup>
import { Ckeditor } from '@ckeditor/ckeditor5-vue'
import {
  Autoformat,
  BlockQuote,
  Bold,
  ClassicEditor,
  Essentials,
  Heading,
  Italic,
  Link,
  List,
  Paragraph,
  Table,
  TableToolbar,
  Underline,
} from 'ckeditor5'
import 'ckeditor5/ckeditor5.css'

/**
 * Shared CKEditor 5 wrapper — used wherever a CMS-style rich-text field
 * needs more than a plain textarea (currently CmsPageForm.vue's Body/
 * বডি fields). A deliberately small plugin set (headings, bold/italic/
 * underline, links, bulleted/numbered lists, blockquote, a basic table) —
 * enough for a static content page, not a full document editor (no
 * images/media/code blocks/fonts/alignment). `licenseKey: 'GPL'` is
 * required by CKEditor 5 v42+ for the free, self-hosted open-source
 * license (no paid account, no watermark). The saved value is plain HTML
 * — rendered back with `v-html` + the matching `ckeditor5-content.css`
 * import on the public frontend (see modules/cms/components/CmsPageView.vue
 * in the Nuxt app), so the editing view and the published view use the
 * exact same CKEditor-authored markup/typography. The backend sanitizes
 * against an allowlist of exactly this plugin set (CmsHtmlSanitizer) —
 * adding a plugin here (images, alignment, ...) means widening that
 * allowlist too, or its output will be stripped on save.
 */
defineProps({
  modelValue: { type: String, default: '' },
})

defineEmits(['update:modelValue'])

const editorConfig = {
  licenseKey: 'GPL',
  plugins: [Essentials, Paragraph, Heading, Bold, Italic, Underline, Link, List, BlockQuote, Table, TableToolbar, Autoformat],
  toolbar: ['heading', '|', 'bold', 'italic', 'underline', 'link', '|', 'bulletedList', 'numberedList', '|', 'blockQuote', 'insertTable', '|', 'undo', 'redo'],
  table: {
    contentToolbar: ['tableColumn', 'tableRow', 'mergeTableCells'],
  },
}
</script>

<template>
  <Ckeditor
    :editor="ClassicEditor"
    :model-value="modelValue"
    :config="editorConfig"
    @update:model-value="$emit('update:modelValue', $event)"
  />
</template>
