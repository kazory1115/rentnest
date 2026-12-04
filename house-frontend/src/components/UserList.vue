<template>
  <div>
    <div v-if="users.length === 0" class="text-center text-slate-500 p-12">
      <i class="fas fa-users text-4xl text-slate-400 mb-3"></i>
      <h3 class="text-xl font-semibold">目前沒有任何用戶</h3>
      <p class="text-sm text-slate-500 mt-1">
        點擊右上角按鈕來新增第一位用戶。
      </p>
    </div>

    <!-- Desktop Table -->
    <div v-else class="hidden md:block">
      <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50">
          <tr>
            <th
              scope="col"
              class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider"
            >
              姓名
            </th>
            <th
              scope="col"
              class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider"
            >
              Email
            </th>
            <th
              scope="col"
              class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider"
            >
              角色
            </th>
            <th
              scope="col"
              class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider"
            >
              聯絡資訊
            </th>
            <th scope="col" class="relative px-6 py-3">
              <span class="sr-only">操作</span>
            </th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-slate-200">
          <tr
            v-for="user in users"
            :key="user.id"
            class="hover:bg-slate-50 transition-colors"
          >
            <td class="px-6 py-4 whitespace-nowrap">
              <div class="text-sm font-semibold text-slate-900">
                {{ user.name }}
              </div>
              <div class="text-xs text-slate-500">ID: {{ user.id }}</div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600">
              {{ user.email }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
              <span
                :class="roleClass(user.role)"
                class="px-2.5 py-1 inline-flex text-xs leading-5 font-semibold rounded-full"
              >
                {{ roleText(user.role) }}
              </span>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600">
              <div v-if="user.phone_number">{{ user.phone_number }}</div>
              <div v-if="user.line_id" class="text-xs text-slate-500">
                Line: {{ user.line_id }}
              </div>
            </td>
            <td
              class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2"
            >
              <button
                @click="$emit('edit-user', user.id)"
                class="text-teal-600 hover:text-teal-800 transition-colors p-1 rounded-md hover:bg-teal-100"
              >
                <i class="fas fa-edit"></i>
                <span class="sr-only">編輯</span>
              </button>
              <button
                @click="$emit('delete-user', user.id)"
                class="text-red-600 hover:text-red-800 transition-colors p-1 rounded-md hover:bg-red-100"
              >
                <i class="fas fa-trash-alt"></i>
                <span class="sr-only">刪除</span>
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Mobile Card List -->
    <div class="md:hidden">
      <ul class="space-y-4 p-4">
        <li
          v-for="user in users"
          :key="user.id"
          class="bg-white p-4 rounded-lg shadow-sm border border-slate-200"
        >
          <div class="flex items-center justify-between mb-3">
            <div>
              <p class="font-semibold text-slate-800">{{ user.name }}</p>
              <p class="text-xs text-slate-500">ID: {{ user.id }}</p>
            </div>
            <span
              :class="roleClass(user.role)"
              class="px-2.5 py-1 text-xs font-semibold rounded-full"
            >
              {{ roleText(user.role) }}
            </span>
          </div>
          <div
            class="text-sm text-slate-600 space-y-2 border-t border-slate-200 pt-3"
          >
            <p>
              <i class="fas fa-envelope fa-fw mr-2 text-slate-400"></i
              >{{ user.email }}
            </p>
            <p v-if="user.phone_number">
              <i class="fas fa-phone fa-fw mr-2 text-slate-400"></i
              >{{ user.phone_number }}
            </p>
            <p v-if="user.line_id">
              <i class="fab fa-line fa-fw mr-2 text-slate-400"></i
              >{{ user.line_id }}
            </p>
          </div>
          <div
            class="flex justify-end space-x-2 mt-4 border-t border-slate-200 pt-3"
          >
            <button
              @click="$emit('edit-user', user.id)"
              class="text-sm py-1 px-3 rounded-md bg-slate-100 hover:bg-slate-200 transition-colors text-slate-700"
            >
              編輯
            </button>
            <button
              @click="$emit('delete-user', user.id)"
              class="text-sm py-1 px-3 rounded-md bg-red-100 hover:bg-red-200 transition-colors text-red-700"
            >
              刪除
            </button>
          </div>
        </li>
      </ul>
    </div>
  </div>
</template>

<script setup>
import { defineProps, defineEmits } from 'vue';

const props = defineProps({
  users: {
    type: Array,
    required: true,
  },
});

const emits = defineEmits(['edit-user', 'delete-user']);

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

<style scoped>
/* UserList styles */
</style>
