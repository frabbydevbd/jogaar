<script setup>
/**
 * Read-only visibility — signals have no moderation surface at all (see
 * docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md §11: "no moderation needed").
 * `would_pay_prices` is a plain array of amounts, deliberately never
 * attached to a user identity — see AdminSolutionResource.
 */
defineProps({
  signalSummary: { type: Object, default: null },
  wouldPayPrices: { type: Array, default: () => [] },
})
</script>

<template>
  <section>
    <h2 class="font-semibold mb-2">Signals</h2>

    <dl v-if="signalSummary" class="flex flex-wrap gap-4 text-sm">
      <div>
        <dt class="text-gray-500">Interested</dt>
        <dd class="font-semibold">{{ signalSummary.interested }}</dd>
      </div>
      <div>
        <dt class="text-gray-500">Would use</dt>
        <dd class="font-semibold">{{ signalSummary.would_use }}</dd>
      </div>
      <div>
        <dt class="text-gray-500">Used</dt>
        <dd class="font-semibold">{{ signalSummary.used }}</dd>
      </div>
      <div>
        <dt class="text-gray-500">Would pay</dt>
        <dd class="font-semibold">{{ signalSummary.would_pay }}</dd>
      </div>
    </dl>

    <p v-if="wouldPayPrices.length" class="mt-2 text-sm text-gray-600">
      Expected prices (৳): {{ wouldPayPrices.join(', ') }}
    </p>
  </section>
</template>
