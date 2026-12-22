<template>
  <footer class="bg-[#241735] py-8 text-white">
    <div class="rn-container space-y-5">
      <div class="flex flex-wrap items-center justify-between gap-5">
        <router-link
          to="/"
          class="inline-flex items-center"
          aria-label="RentNest 首頁"
          ><BrandLogo inverse :size="38"
        /></router-link>
        <nav
          class="flex flex-wrap gap-5 text-sm font-semibold"
          aria-label="頁尾導覽"
        >
          <router-link to="/my-favorites" class="hover:underline"
            >我的收藏</router-link
          >
          <router-link
            v-if="
              !auth.isAuthenticated ||
              auth.isAdmin ||
              auth.user?.role === 'owner'
            "
            :to="
              auth.isAdmin
                ? '/admin/properties/create'
                : '/my-properties/create'
            "
            class="hover:underline"
            >刊登物件</router-link
          >
        </nav>
      </div>
      <p class="border-t border-white/15 pt-4 text-xs text-slate-300">
        個人全端作品 · 展示房源與交易情境均為虛構
      </p>
    </div>
  </footer>
</template>

<script setup>
import BrandLogo from './common/BrandLogo.vue';
import { useAuthStore } from '../stores/auth';

defineOptions({ name: 'AppFooter' });

const auth = useAuthStore();
</script>
