import { createRouter, createWebHistory } from 'vue-router'
import Login from '../modules/auth/views/Login.vue'
import { useAuthStore } from '../modules/auth/stores/auth'
import Analytics from '../modules/analytics/views/Analytics.vue'
import CategoriesList from '../modules/categories/views/CategoriesList.vue'
import CategoryForm from '../modules/categories/views/CategoryForm.vue'
import CmsPageForm from '../modules/cms-pages/views/CmsPageForm.vue'
import CmsPagesList from '../modules/cms-pages/views/CmsPagesList.vue'
import Dashboard from '../modules/dashboard/views/Dashboard.vue'
import FaqForm from '../modules/faqs/views/FaqForm.vue'
import FaqsList from '../modules/faqs/views/FaqsList.vue'
import IndustriesList from '../modules/industries/views/IndustriesList.vue'
import IndustryForm from '../modules/industries/views/IndustryForm.vue'
import LocationsList from '../modules/locations/views/LocationsList.vue'
import LocationForm from '../modules/locations/views/LocationForm.vue'
import ProblemChallengeForm from '../modules/problem-challenges/views/ProblemChallengeForm.vue'
import ProblemChallengesList from '../modules/problem-challenges/views/ProblemChallengesList.vue'
import ProblemDetail from '../modules/problems/views/ProblemDetail.vue'
import ProblemsList from '../modules/problems/views/ProblemsList.vue'
import ReportsList from '../modules/reports/views/ReportsList.vue'
import SiteSettings from '../modules/site-settings/views/SiteSettings.vue'
import SolutionDetail from '../modules/solutions/views/SolutionDetail.vue'
import SolutionsList from '../modules/solutions/views/SolutionsList.vue'
import UserDetail from '../modules/users/views/UserDetail.vue'
import UsersList from '../modules/users/views/UsersList.vue'
import WeeklyChallengeForm from '../modules/weekly-challenges/views/WeeklyChallengeForm.vue'
import WeeklyChallengesList from '../modules/weekly-challenges/views/WeeklyChallengesList.vue'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/', name: 'dashboard', component: Dashboard },

    { path: '/login', name: 'login', component: Login },

    { path: '/problems', name: 'problems.index', component: ProblemsList },
    { path: '/problems/:id', name: 'problems.show', component: ProblemDetail, props: true },

    { path: '/problem-reports', name: 'problem-reports.index', component: ReportsList },

    { path: '/solutions', name: 'solutions.index', component: SolutionsList },
    { path: '/solutions/:id', name: 'solutions.show', component: SolutionDetail, props: true },

    { path: '/users', name: 'users.index', component: UsersList },
    { path: '/users/:id', name: 'users.show', component: UserDetail, props: true },

    { path: '/categories', name: 'categories.index', component: CategoriesList },
    { path: '/categories/new', name: 'categories.create', component: CategoryForm },
    { path: '/categories/:id', name: 'categories.edit', component: CategoryForm, props: true },

    { path: '/industries', name: 'industries.index', component: IndustriesList },
    { path: '/industries/new', name: 'industries.create', component: IndustryForm },
    { path: '/industries/:id', name: 'industries.edit', component: IndustryForm, props: true },

    { path: '/locations', name: 'locations.index', component: LocationsList },
    { path: '/locations/new', name: 'locations.create', component: LocationForm },
    { path: '/locations/:id', name: 'locations.edit', component: LocationForm, props: true },

    { path: '/cms/pages', name: 'cms-pages.index', component: CmsPagesList },
    { path: '/cms/pages/new', name: 'cms-pages.create', component: CmsPageForm },
    { path: '/cms/pages/:id', name: 'cms-pages.edit', component: CmsPageForm, props: true },

    { path: '/cms/faqs', name: 'cms-faqs.index', component: FaqsList },
    { path: '/cms/faqs/new', name: 'cms-faqs.create', component: FaqForm },
    { path: '/cms/faqs/:id', name: 'cms-faqs.edit', component: FaqForm, props: true },

    { path: '/analytics', name: 'analytics', component: Analytics },

    { path: '/site-settings', name: 'site-settings', component: SiteSettings },

    { path: '/problem-challenges', name: 'problem-challenges.index', component: ProblemChallengesList },
    { path: '/problem-challenges/new', name: 'problem-challenges.create', component: ProblemChallengeForm },
    { path: '/problem-challenges/:id', name: 'problem-challenges.edit', component: ProblemChallengeForm, props: true },

    { path: '/weekly-challenges', name: 'weekly-challenges.index', component: WeeklyChallengesList },
    { path: '/weekly-challenges/new', name: 'weekly-challenges.create', component: WeeklyChallengeForm },
    { path: '/weekly-challenges/:id', name: 'weekly-challenges.edit', component: WeeklyChallengeForm, props: true },
  ],
})

/**
 * Every route except /login requires an authenticated admin/super_admin —
 * one blanket rule, not per-route meta, because that's genuinely true of
 * every route registered above (confirmed by reading this file in full).
 * The backend's own auth:sanctum + admin middleware on /api/v1/admin/* is
 * still the real security boundary (docs/ADMIN_MODULES.md §5) — this guard
 * only keeps the SPA's own navigation from rendering a view it knows will
 * fail, and gives a guest/non-admin a real login page instead of a silent
 * 401/403 discovered only once the view's own API calls come back.
 *
 * fetchUser() is resolved HERE, once, rather than in App.vue's onMounted —
 * see the Phase 5.10 final report §C for why: App.vue's onMounted and this
 * guard's first invocation are not reliably ordered relative to each other
 * (Vue Router's initial navigation runs independently of when the root
 * component finishes mounting), so App.vue's own fetchUser() call was
 * removed to avoid a real race — this guard is now the single place that
 * decides "has the session been resolved yet."
 */
router.beforeEach(async (to) => {
  const authStore = useAuthStore()

  if (!authStore.loaded) {
    await authStore.fetchUser()
  }

  if (to.name === 'login') {
    // An authenticated non-admin is deliberately NOT redirected away from
    // /login — Login.vue's own submit flow already logs a non-admin back
    // out immediately on a failed authorization check (see Login.vue), but
    // a user already authenticated on the admin panel's own session
    // (independent of the public frontend's session since 2026-10-03 —
    // docs/PROJECT_ARCHITECTURE.md §5.6) as a non-admin should still be
    // able to see the login form (e.g. to sign in as a different, admin
    // account) rather than being bounced in a redirect loop against the
    // rule below.
    if (authStore.isAuthenticated && authStore.isAdmin) {
      return '/'
    }
    return true
  }

  if (!authStore.isAuthenticated || !authStore.isAdmin) {
    return { path: '/login', query: { redirect: to.fullPath } }
  }

  return true
})

export default router
