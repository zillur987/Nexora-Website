<script setup>
import {ref} from 'vue';
import {useRoute,useRouter} from 'vue-router';
import {useAuthStore} from '../../stores/auth';
const auth=useAuthStore(),route=useRoute(),router=useRouter();
const form=ref({email:'',password:'',remember:true}),error=ref(''),errors=ref({});
async function submit(){
 error.value='';errors.value={};
 try{await auth.login(form.value);await router.replace(typeof route.query.redirect==='string'?route.query.redirect:'/admin');}
 catch (e) {
    console.error('Login failed:', e);

    const status = e.response?.status;

    if (status === 422) {
        errors.value = e.response.data.errors || {};
        error.value = e.response.data.message || 'Please check your details.';
    } else if (status === 401) {
        error.value = 'Invalid email address or password.';
    } else if (status === 419) {
        error.value = 'Your session expired. Please refresh and try again.';
    } else if (status === 404) {
        error.value = 'Login API route not found. Please check your Laravel routes.';
    } else if (status === 500) {
        error.value = 'Server error. Please check Laravel logs.';
    } else {
        error.value = e.response?.data?.message || e.message || 'Unable to sign in.';
    }
}
}
</script>
<template>
 <main class="login-page"><section class="login-card">
  <RouterLink to="/" class="brand login-brand"><span class="brand-mark">N</span><span class="brand-name">NEXORA<span> DIGITAL</span></span></RouterLink>
  <div class="login-intro"><span class="eyebrow eyebrow-dark">ADMINISTRATION PORTAL</span><h1>Welcome<br>back.</h1><p>Sign in to manage your company workspace.</p></div>
  <form class="login-form" @submit.prevent="submit">
   <div v-if="error" class="login-error" role="alert">{{error}}</div>
   <label for="email">Email address</label><input id="email" v-model.trim="form.email" type="email" autocomplete="username" placeholder="you@company.com" required>
   <small v-if="errors.email" class="field-error">{{errors.email[0]}}</small>
   <label for="password">Password</label><input id="password" v-model="form.password" type="password" autocomplete="current-password" placeholder="Enter your password" required>
   <small v-if="errors.password" class="field-error">{{errors.password[0]}}</small>
   <label class="remember-row"><input v-model="form.remember" type="checkbox"><span>Remember me</span></label>
   <button class="button button-dark login-submit" type="submit" :disabled="auth.loading">{{auth.loading?'Signing in…':'Sign in to workspace'}} <span>↗</span></button>
  </form><p class="login-footnote">Protected workspace · Authorized users only</p>
 </section><div class="login-side-copy"><span>THINK. BUILD. EVOLVE.</span><p>One workspace.<br>Better possibilities.</p></div></main>
</template>
