<template>
  <div class="relative flex items-center gap-1.5 w-full">
    <input
      :id="id"
      type="text"
      inputmode="numeric"
      lang="fr"
      :value="displayValue"
      :placeholder="placeholder"
      :required="required"
      :disabled="disabled"
      maxlength="10"
      @input="onTextInput"
      class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#E3DDF0] rounded-xl text-[#1E1A2B] tabular-nums placeholder:text-[#5A5470] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED]"
    />
    <button
      type="button"
      :disabled="disabled"
      @click="openNativePicker"
      aria-label="Ouvrir le calendrier"
      title="Choisir une date"
      class="min-h-[44px] min-w-[44px] shrink-0 rounded-xl border border-[#E3DDF0] bg-[#F3F0FF] hover:bg-white text-[#7C3AED] inline-flex items-center justify-center cursor-pointer disabled:opacity-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED]"
    >
      <Calendar class="w-4 h-4" aria-hidden="true" />
    </button>
    <input
      ref="nativeInputRef"
      type="date"
      lang="fr"
      :value="modelValue"
      :disabled="disabled"
      tabindex="-1"
      aria-hidden="true"
      @input="onNativeChange"
      class="sr-only"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue';
import { Calendar } from 'lucide-vue-next';

const props = withDefaults(
  defineProps<{
    modelValue: string;
    id?: string;
    placeholder?: string;
    required?: boolean;
    disabled?: boolean;
  }>(),
  {
    id: undefined,
    placeholder: 'jj/mm/aaaa',
    required: false,
    disabled: false,
  }
);

const emit = defineEmits<{
  (e: 'update:modelValue', value: string): void;
  (e: 'change', value: string): void;
}>();

const nativeInputRef = ref<HTMLInputElement | null>(null);
const displayValue = ref(isoToFr(props.modelValue));

function isoToFr(iso?: string): string {
  if (!iso) return '';
  const match = iso.match(/^(\d{4})-(\d{2})-(\d{2})$/);
  if (!match) return iso;
  return `${match[3]}/${match[2]}/${match[1]}`;
}

function frToIso(fr: string): string | null {
  const match = fr.match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
  if (!match) return null;
  const [, dd, mm, yyyy] = match;
  const day = Number(dd);
  const month = Number(mm);
  const year = Number(yyyy);
  if (month < 1 || month > 12 || day < 1 || day > 31 || year < 1900 || year > 2100) return null;
  return `${yyyy}-${mm}-${dd}`;
}

function onTextInput(event: Event) {
  const input = event.target as HTMLInputElement;
  const digits = input.value.replace(/\D/g, '').slice(0, 8);
  let formatted = digits;
  if (digits.length > 4) {
    formatted = `${digits.slice(0, 2)}/${digits.slice(2, 4)}/${digits.slice(4)}`;
  } else if (digits.length > 2) {
    formatted = `${digits.slice(0, 2)}/${digits.slice(2)}`;
  }
  displayValue.value = formatted;
  if (input.value !== formatted) {
    input.value = formatted;
  }

  const iso = frToIso(formatted);
  if (iso) {
    emit('update:modelValue', iso);
    emit('change', iso);
  } else if (formatted === '') {
    emit('update:modelValue', '');
    emit('change', '');
  }
}

function onNativeChange(event: Event) {
  const value = (event.target as HTMLInputElement).value;
  displayValue.value = isoToFr(value);
  emit('update:modelValue', value);
  emit('change', value);
}

function openNativePicker() {
  const el = nativeInputRef.value;
  if (!el) return;
  if (typeof el.showPicker === 'function') {
    try {
      el.showPicker();
      return;
    } catch {
      // Fallback
    }
  }
  el.focus();
  el.click();
}

watch(
  () => props.modelValue,
  (val) => {
    const formatted = isoToFr(val);
    if (formatted !== displayValue.value) {
      displayValue.value = formatted;
    }
  }
);
</script>
