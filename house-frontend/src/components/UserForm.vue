<template>
  <div class="bg-white p-6 rounded-lg shadow-md">
    <LoadingSkeleton v-if="isLoading" variant="form" label="使用者表單載入中" />
    <LoadError v-else-if="loadError" :message="loadError" @retry="fetchUser(userId)" />
    <form v-else @submit.prevent="handleSubmit">
      <div class="mb-4">
        <label for="name" class="block text-gray-700 text-sm font-bold mb-2"
          >姓名</label
        >
        <input
          type="text"
          id="name"
          v-model="form.name"
          class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
          required
        />
      </div>
      <div class="mb-4">
        <label for="email" class="block text-gray-700 text-sm font-bold mb-2"
          >Email</label
        >
        <input
          type="email"
          id="email"
          v-model="form.email"
          class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
          required
        />
      </div>
      <div class="mb-4">
        <label for="password" class="block text-gray-700 text-sm font-bold mb-2"
          >密碼 (留空則不修改)</label
        >
        <input
          type="password"
          id="password"
          v-model="form.password"
          class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
        />
      </div>
      <div class="mb-4">
        <label for="role" class="block text-gray-700 text-sm font-bold mb-2"
          >角色</label
        >
        <select
          id="role"
          v-model="form.role"
          class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
          required
        >
          <option value="admin">管理員</option>
          <option value="owner">刊登者</option>
          <option value="seeker">使用者</option>
        </select>
      </div>

      <div class="mb-4">
        <label
          for="phone_number"
          class="block text-gray-700 text-sm font-bold mb-2"
          >電話</label
        >
        <input
          type="text"
          id="phone_number"
          v-model="form.phone_number"
          class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
        />
      </div>
      <div class="mb-4">
        <label class="block text-gray-700 text-sm font-bold mb-2"
          >個人簡介:</label
        >
        <textarea
          v-model="form.introduction"
          rows="4"
          class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
        ></textarea>
      </div>

      <div class="mb-4">
        <label for="line_id" class="block text-gray-700 text-sm font-bold mb-2"
          >Line ID</label
        >
        <input
          type="text"
          id="line_id"
          v-model="form.line_id"
          class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
        />
      </div>

      <div class="flex items-center justify-between">
        <button
          type="submit"
          class="px-4 py-2 bg-teal-500 text-white rounded-md hover:bg-green-600"
        >
          {{ isEditMode ? '更新用戶' : '新增用戶' }}
        </button>

        <button
          @click="$router.back()"
          type="button"
          class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline"
        >
          取消
        </button>
      </div>
    </form>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import apiClient from '../api';
import { useNotificationStore } from '../stores/notification';
import LoadingSkeleton from './common/LoadingSkeleton.vue';
import LoadError from './common/LoadError.vue';

const route = useRoute();
const router = useRouter();
const notificationStore = useNotificationStore();

const isEditMode = ref(false);
const userId = ref(null);
const isLoading = ref(Boolean(route.params.id));
const loadError = ref('');

const form = reactive({
  name: '',
  email: '',
  password: '',
  role: 'user',
  phone_number: '',
  line_id: '',
  introduction: '',
});

// 載入用戶資料 (編輯模式)
const fetchUser = async (id) => {
  isLoading.value = true;
  loadError.value = '';
  try {
    const response = await apiClient.get(`/admin/users/${id}`);
    const user = response.data;
    Object.assign(form, {
      name: user.name,
      email: user.email,
      role: user.role,
      phone_number: user.phone_number,
      line_id: user.line_id,
      introduction: user.introduction,
      password: '', // 編輯時不顯示密碼，留空表示不修改
    });
  } catch (error) {
    console.error('Error fetching user:', error);
    loadError.value = '使用者資料載入失敗，請重新載入。';
    notificationStore.showToastMessage('載入用戶資料失敗！', 'error');
  } finally {
    isLoading.value = false;
  }
};

// 提交表單
const handleSubmit = async () => {
  try {
    if (isEditMode.value) {
      // 更新用戶
      const dataToSubmit = { ...form };
      if (!dataToSubmit.password) {
        delete dataToSubmit.password; // 如果密碼為空，則不傳遞密碼欄位
      }
      await apiClient.put(`/admin/users/${userId.value}`, dataToSubmit);
      notificationStore.showToastMessage('用戶更新成功！', 'success');
    } else {
      // 新增用戶
      await apiClient.post('/admin/users', form);
      notificationStore.showToastMessage('用戶新增成功！', 'success');
    }
    router.push('/admin/users'); // 跳轉回用戶列表頁
  } catch (error) {
    console.error(
      'Error saving user:',
      error.response ? error.response.data : error
    );
    notificationStore.showToastMessage(
      error.response?.data?.message || '儲存失敗！',
      'error'
    );
  }
};

onMounted(() => {
  if (route.params.id) {
    isEditMode.value = true;
    userId.value = route.params.id;
    fetchUser(route.params.id);
  }
});
</script>

<style scoped>
/* UserForm styles */
</style>
