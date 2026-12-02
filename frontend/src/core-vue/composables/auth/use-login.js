import { ref } from 'vue'
import { auth, form } from '@/services/shortcuts/services-shortcut.js'
import { validateLoginForm } from '@/services/auth/formRequest/login-form-request.js'
import { ajaxHelper } from '@/core/helpers/ajax-helper.js'

export const useLogin = () => {
  const formDatas = ref({})

  const submit = async () => {
    form.clearErrors()

    const validation = validateLoginForm(formDatas.value)
    if (!validation.valid) {
      return false
    }

    const response = await auth.login(formDatas.value)
    if (!ajaxHelper.isSuccess(response.status)) {
      form.addError('login.unauthorize', 'auth.login_error_token')
      return false
    }

    return true
  }

  return {
    formDatas,
    login: {
      submit,
    },
  }
}
