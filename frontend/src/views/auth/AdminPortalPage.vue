<script setup>
import { ref } from 'vue'
import { route, router, t } from '@/services/shortcuts/services-shortcut.js'
import { useAdminPortalHead } from '@/head/use-admin-portal-head.js'
import LoaderComponent from '@/components/LoaderComponent.vue'
import InputComponent from '@/services/form/views/inputs/InputComponent.vue'
import ErrorFormComponent from '@/services/form/views/ErrorFormComponent.vue'
import { useLogin } from '@/core-vue/composables/auth/use-login.js'

useAdminPortalHead()

const { formDatas, login } = useLogin()
const loginButton = ref()

const isInternalPath = path => path.startsWith('/') && !path.startsWith('//')

const handleLogin = async () => {
  const isAuthenticated = await login.submit()
  if (!isAuthenticated) {
    return
  }

  const requestedPath = route.get('redirect') ?? '/'
  const destination = isInternalPath(requestedPath) ? requestedPath : '/'

  await router.push(destination)
}
</script>

<template>
  <main class="admin-portal | d-flex j-center a-center">
    <div class="admin-portal__card | w-100 f-column g-20">
      <h1 class="fw-400 text-center">
        {{ t('auth.login_title') }}
      </h1>
      <p class="color-neutral-700 text-center">
        {{ t('auth.admin_portal_notice') }}
      </p>
      <form
        @submit.prevent="loginButton?.runCallback()"
        class="d-flex f-column"
      >
        <div class="form-row">
          <InputComponent
            v-model="formDatas.identifier"
            name="identifier"
            type="text"
            :label="t('auth.login_identifier')"
            :required="true"
            autocomplete="username"
            form="login"
          />
        </div>

        <div class="form-row">
          <InputComponent
            v-model="formDatas.password"
            name="password"
            type="password"
            :label="t('auth.login_password')"
            :required="true"
            autocomplete="current-password"
            form="login"
          />
        </div>

        <div class="form-row">
          <ErrorFormComponent name="login.unauthorize" />
        </div>

        <div class="form-row">
          <LoaderComponent
            ref="loginButton"
            :cb="handleLogin"
            buttonType="submit"
            buttonClasses="btn btn-primary w-100"
          >
            {{ t('auth.login_button') }}
          </LoaderComponent>
        </div>
      </form>
    </div>
  </main>
</template>

<style lang="scss" scoped>
.admin-portal {
  min-height: 100dvh;
  padding: 20px;

  &__card {
    max-width: 450px;
  }
}
</style>
