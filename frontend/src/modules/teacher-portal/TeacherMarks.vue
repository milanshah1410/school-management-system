<template>
  <div>
    <div class="page-header">
      <h1 class="page-title">Exam Marks</h1>
      <p class="page-subtitle">Enter marks for your students</p>
    </div>
    <div class="card" style="padding:2rem;text-align:center;color:#64748b;">
      <div style="font-size:2.5rem;margin-bottom:0.75rem;">📊</div>
      <p>Select an exam schedule and class to enter marks.</p>
      <RouterLink to="/examinations" class="btn btn-primary" style="margin-top:1rem;display:inline-flex;">Go to Examinations Module</RouterLink>
    </div>
  </div>
</template>

<script setup lang="ts">
import { RouterLink } from 'vue-router'
</script>
