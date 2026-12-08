<template>
  <div class="bg-slate-50 min-h-screen">
    <div class="container mx-auto p-4 sm:p-6 lg:p-8">
      <div class="max-w-7xl mx-auto">
        <LoadingSkeleton v-if="isLoading" variant="profile" label="個人資料載入中" />
        <LoadError v-else-if="loadError" :message="loadError" @retry="loadProfile" />
        <!-- Profile Card -->
        <div
          v-else-if="user"
          class="bg-white rounded-2xl shadow-lg overflow-hidden"
        >
          <!-- Card Header -->
          <div class="p-6 border-b border-slate-200">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <div
                  class="w-16 h-16 bg-slate-200 rounded-full flex items-center justify-center"
                >
                  <i class="fas fa-user text-3xl text-slate-500"></i>
                </div>
              </div>
              <div class="ml-5 flex-grow">
                <h1 class="text-2xl font-bold text-slate-800">
                  {{ user.name }}
                </h1>
                <p class="text-sm text-slate-500">{{ user.email }}</p>
              </div>
              <div v-if="!isEditing" class="flex-shrink-0">
                <button
                  @click="startEdit"
                  class="text-sm font-medium text-teal-600 hover:text-teal-800 transition-colors"
                >
                  <i class="fas fa-pencil-alt mr-1"></i>編輯
                </button>
              </div>
            </div>
          </div>

          <!-- Display Mode -->
          <div v-if="!isEditing" class="p-6">
            <dl class="grid grid-cols-1 sm:grid-cols-3 gap-x-4 gap-y-8">
              <div class="sm:col-span-1">
                <dt class="text-sm font-medium text-slate-500">電話</dt>
                <dd class="mt-1 text-sm text-slate-900">
                  {{ user.phone_number || '未提供' }}
                </dd>
              </div>
              <div class="sm:col-span-1">
                <dt class="text-sm font-medium text-slate-500">Line ID</dt>
                <dd class="mt-1 text-sm text-slate-900">
                  {{ user.line_id || '未提供' }}
                </dd>
              </div>
              <div class="sm:col-span-1">
                <dt class="text-sm font-medium text-slate-500">角色</dt>
                <dd class="mt-1 text-sm text-slate-900">
                  <span
                    :class="roleClass(user.role)"
                    class="px-2.5 py-1 inline-flex text-xs leading-5 font-semibold rounded-full"
                  >
                    {{ roleText(user.role) }}
                  </span>
                </dd>
              </div>
              <div class="sm:col-span-3">
                <dt class="text-sm font-medium text-slate-500">個人簡介</dt>
                <dd class="mt-1 text-sm text-slate-900 whitespace-pre-wrap">
                  {{ user.introduction || '未提供' }}
                </dd>
              </div>
            </dl>
          </div>

          <!-- Editing Mode -->
          <form v-else @submit.prevent="handleUpdateProfile" class="p-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
              <!-- Name -->
              <div class="sm:col-span-1">
                <label
                  for="name"
                  class="block text-sm font-medium text-slate-700"
                  >姓名</label
                >
                <input
                  type="text"
                  id="name"
                  v-model="editableUser.name"
                  class="mt-1 block w-full px-3 py-2 border border-slate-300 rounded-md shadow-sm focus:outline-none focus:ring-teal-500 focus:border-teal-500 sm:text-sm"
                />
              </div>
              <!-- Email (disabled) -->
              <div class="sm:col-span-1">
                <label
                  for="email"
                  class="block text-sm font-medium text-slate-700"
                  >電子郵件</label
                >
                <input
                  type="email"
                  id="email"
                  v-model="editableUser.email"
                  disabled
                  class="mt-1 block w-full px-3 py-2 border border-slate-300 rounded-md shadow-sm bg-slate-100 text-slate-500 cursor-not-allowed sm:text-sm"
                />
              </div>
              <!-- Phone -->
              <div class="sm:col-span-1">
                <label
                  for="phone_number"
                  class="block text-sm font-medium text-slate-700"
                  >電話</label
                >
                <input
                  type="tel"
                  id="phone_number"
                  v-model="editableUser.phone_number"
                  class="mt-1 block w-full px-3 py-2 border border-slate-300 rounded-md shadow-sm focus:outline-none focus:ring-teal-500 focus:border-teal-500 sm:text-sm"
                />
              </div>
              <!-- Line ID -->
              <div class="sm:col-span-1">
                <label
                  for="line_id"
                  class="block text-sm font-medium text-slate-700"
                  >Line ID</label
                >
                <input
                  type="text"
                  id="line_id"
                  v-model="editableUser.line_id"
                  class="mt-1 block w-full px-3 py-2 border border-slate-300 rounded-md shadow-sm focus:outline-none focus:ring-teal-500 focus:border-teal-500 sm:text-sm"
                />
              </div>
              <!-- Introduction -->
              <div class="sm:col-span-2">
                <label
                  for="introduction"
                  class="block text-sm font-medium text-slate-700"
                  >個人簡介</label
                >
                <textarea
                  id="introduction"
                  v-model="editableUser.introduction"
                  rows="4"
                  class="mt-1 block w-full px-3 py-2 border border-slate-300 rounded-md shadow-sm focus:outline-none focus:ring-teal-500 focus:border-teal-500 sm:text-sm"
                ></textarea>
              </div>
              <!-- Password -->
              <div class="sm:col-span-2 border-t border-slate-200 pt-6">
                <p class="text-sm text-slate-600 mb-2">
                  若要更改密碼，請填寫以下欄位：
                </p>
              </div>
              <div class="sm:col-span-1">
                <label
                  for="password"
                  class="block text-sm font-medium text-slate-700"
                  >新密碼</label
                >
                <input
                  type="password"
                  id="password"
                  v-model="editableUser.password"
                  class="mt-1 block w-full px-3 py-2 border border-slate-300 rounded-md shadow-sm focus:outline-none focus:ring-teal-500 focus:border-teal-500 sm:text-sm"
                />
              </div>
              <div class="sm:col-span-1">
                <label
                  for="password_confirmation"
                  class="block text-sm font-medium text-slate-700"
                  >確認新密碼</label
                >
                <input
                  type="password"
                  id="password_confirmation"
                  v-model="editableUser.password_confirmation"
                  class="mt-1 block w-full px-3 py-2 border border-slate-300 rounded-md shadow-sm focus:outline-none focus:ring-teal-500 focus:border-teal-500 sm:text-sm"
                />
              </div>
            </div>
            <!-- Form Actions -->
            <div class="mt-8 flex justify-end space-x-3">
              <button
                @click="cancelEdit"
                type="button"
                class="px-4 py-2 text-sm font-medium text-slate-700 bg-white border border-slate-300 rounded-md shadow-sm hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-slate-500"
              >
                取消
              </button>
              <button
                type="submit"
                class="px-4 py-2 text-sm font-medium text-white bg-teal-600 border border-transparent rounded-md shadow-sm hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-teal-500"
              >
                儲存變更
              </button>
            </div>
          </form>
        </div>
        <div v-else class="text-center text-slate-500 py-24">
          <p>找不到使用者資料。</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, reactive } from 'vue';
import { useAuthStore } from '@/stores/auth';
import { useNotificationStore } from '@/stores/notification';
import LoadingSkeleton from '../../components/common/LoadingSkeleton.vue';
import LoadError from '../../components/common/LoadError.vue';

const authStore = useAuthStore();
const notificationStore = useNotificationStore();
const user = ref(null);
const isEditing = ref(false);
const isLoading = ref(true); // Add loading state
const loadError = ref('');
const editableUser = reactive({
  name: '',
  email: '',
  phone_number: '',
  line_id: '',
  introduction: '',
  password: '',
  password_confirmation: '',
});

const loadProfile = async () => {
  isLoading.value = true;
  loadError.value = '';
  try {
    if (!authStore.user) await authStore.fetchUser();
    user.value = authStore.user;
    if (!user.value) loadError.value = '請重新登入後查看個人資料。';
  } catch {
    loadError.value = '個人資料載入失敗，請重新登入或稍後重試。';
  } finally {
    isLoading.value = false;
  }
};
onMounted(loadProfile);

const startEdit = () => {
  isEditing.value = true;
  if (user.value) {
    editableUser.name = user.value.name;
    editableUser.email = user.value.email;
    editableUser.phone_number = user.value.phone_number;
    editableUser.line_id = user.value.line_id;
    editableUser.introduction = user.value.introduction;
    editableUser.password = '';
    editableUser.password_confirmation = '';
  }
};

const cancelEdit = () => {
  isEditing.value = false;
};

const handleUpdateProfile = async () => {
  try {
    const dataToSubmit = { ...editableUser };
    if (!dataToSubmit.password) {
      delete dataToSubmit.password;
      delete dataToSubmit.password_confirmation;
    }
    await authStore.updateUser(dataToSubmit);
    user.value = { ...authStore.user };
    isEditing.value = false;
    notificationStore.showToastMessage('個人資料更新成功！', 'success');
  } catch (error) {
    notificationStore.showToastMessage(error.message || '更新失敗', 'error');
  }
};

const roleClass = (role) => {
  switch (role) {
    case 'admin':
      return 'bg-red-100 text-red-800';
    case 'owner':
      return 'bg-blue-100 text-blue-800';
    case 'seeker':
      return 'bg-green-100 text-green-800';
    default:
      return 'bg-slate-100 text-slate-800';
  }
};
const roleText = (role) => {
  switch (role) {
    case 'admin':
      return '管理員';
    case 'owner':
      return '刊登者';
    case 'seeker':
      return '使用者';
  }
};
</script>
