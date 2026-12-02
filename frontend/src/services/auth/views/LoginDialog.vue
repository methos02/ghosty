<script setup>
import { ref, watch } from 'vue'
import { t, form } from '@/services/shortcuts/services-shortcut.js'
import DialogComponent from '@/components/DialogComponent.vue'
import LoaderComponent from '@/components/LoaderComponent.vue'
import InputComponent from '@/services/form/views/inputs/InputComponent.vue'
import ErrorFormComponent from '@/services/form/views/ErrorFormComponent.vue'
import { useAuth } from '../src/use-auth.js'
import { useLogin } from '@/core-vue/composables/auth/use-login.js'

const authDialogs = useAuth()

const { formDatas, login } = useLogin()
const dialog = ref()
const loginButton = ref()

watch(
  () => authDialogs.showLoginDialog.value,
  show => {
    dialog.value.toggle(show)
    if (show) {
      form.clearErrors()
    }
  },
)

const handleLogin = async () => {
  const isAuthenticated = await login.submit()
  if (!isAuthenticated) {
    return
  }

  authDialogs.closeDialogs()
}

const switchToRegister = () => {
  authDialogs.openRegisterDialog()
}

const close = () => {
  authDialogs.closeLoginDialog()
}
</script>

<template>
  <DialogComponent
    ref="dialog"
    :title="t('auth.login_title')"
    @dialog-close="close"
  >
    <div class="login-dialog__body | w-full">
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
          <div class="d-flex g-20">
            <LoaderComponent
              ref="loginButton"
              :cb="handleLogin"
              buttonType="submit"
              buttonClasses="btn btn-primary flex-1"
            >
              {{ t('auth.login_button') }}
            </LoaderComponent>
            <button
              type="button"
              @click="switchToRegister"
              class="btn btn-primary-alt | flex-1"
            >
              {{ t('auth.register_switch') }}
            </button>
          </div>
        </div>
      </form>
    </div>
  </DialogComponent>
</template>

<style lang="scss" scoped>
.login-dialog {
  &__body {
    width: calc(100vw - 50px);
    max-width: 450px;
  }

  &__error {
    border: 1px solid var(--danger);
  }
}
</style>
