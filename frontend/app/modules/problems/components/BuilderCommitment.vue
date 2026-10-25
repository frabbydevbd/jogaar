<script setup>
const { t } = useI18n()
const route = useRoute()
const authStore = useAuthStore()
const problemsStore = useProblemsStore()

const props = defineProps({
  problem: { type: Object, required: true },
})

const loginLink = computed(() => `/login?redirect=${encodeURIComponent(route.fullPath)}`)

// A local flag, not a store error — writing the login-required message into
// problemsStore.errors.commitToBuild left it stuck there even after the
// user logged in, since nothing ever cleared it (a real report: "login
// korar por o need login error ashtese"). A plain component ref can't leak
// across navigations or linger past the login that resolves it.
const authRequired = ref(false)

async function toggle() {
  if (!authStore.isAuthenticated) {
    // This app has no route-middleware auth-guard convention yet — see
    // ValidationButtons.vue / SolutionsSection.vue's identical pattern.
    authRequired.value = true
    return
  }

  authRequired.value = false

  if (props.problem.am_building) {
    await problemsStore.retractBuildCommitment(props.problem.id)
  } else {
    await problemsStore.commitToBuild(props.problem.id)
  }
}
</script>

<template>
  <section class="rounded-2xl border border-[#E7E6F0] bg-white p-5">
    <p class="mb-2 text-sm text-gray-700">
      {{ t('problems.builder.count', { count: problem.builder_count ?? 0 }) }}
    </p>

    <ul v-if="problem.builders?.length" class="mb-3 flex flex-wrap gap-2 text-xs text-gray-600">
      <li v-for="builder in problem.builders" :key="builder.id" class="rounded-full bg-gray-100 px-2 py-0.5">
        {{ builder.name }}
      </li>
    </ul>

    <button
      type="button"
      :disabled="problemsStore.loading.commitToBuild || problemsStore.loading.retractBuildCommitment"
      class="rounded-md border px-3 py-1.5 text-sm font-medium disabled:opacity-60"
      :class="problem.am_building ? 'border-secondary bg-secondary/10 text-secondary' : 'border-gray-300 text-gray-700 hover:border-secondary'"
      @click="toggle"
    >
      {{ problem.am_building ? t('problems.builder.committed_button') : t('problems.builder.commit_button') }}
    </button>

    <p v-if="authRequired" class="mt-2 text-sm text-red-600" role="alert">
      {{ t('problems.builder.login_required') }}
      <NuxtLink :to="$localePath(loginLink)" class="underline">{{ t('auth.login_link') }}</NuxtLink>
    </p>
    <p v-else-if="problemsStore.errors.commitToBuild.problem_id" class="mt-2 text-sm text-red-600" role="alert">
      {{ problemsStore.errors.commitToBuild.problem_id[0] }}
    </p>
  </section>
</template>
