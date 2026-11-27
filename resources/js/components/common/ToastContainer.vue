<script setup>
defineProps({
  state: { type: Object, required: true },
  dismiss: { type: Function, required: true },
  pause: { type: Function, required: true },
  resume: { type: Function, required: true },
})

const icons = { success: '✓', error: '✕', warning: '!', info: 'i' }
</script>

<template>
  <div class="tst-region" aria-live="polite" aria-atomic="false">
    <TransitionGroup name="tst" tag="div" class="tst-stack">
      <article
        v-for="item in state.items" :key="item.id"
        :class="['tst', `tst--${item.type}`]"
        role="status"
        @mouseenter="pause(item.id)" @mouseleave="resume(item.id)"
      >
        <span class="tst__icon" aria-hidden="true">{{ icons[item.type] }}</span>
        <div class="tst__body"><strong>{{ item.title }}</strong><p>{{ item.message }}</p></div>
        <button class="tst__close" type="button" aria-label="Dismiss" @click="dismiss(item.id)">×</button>
        <span class="tst__bar" :style="{ animationDuration: item.duration + 'ms', animationPlayState: item.paused ? 'paused' : 'running' }" />
      </article>
    </TransitionGroup>
  </div>
</template>

<style scoped>
.tst-region{position:fixed;top:18px;right:18px;z-index:3000;width:min(380px,calc(100vw - 24px));pointer-events:none}
.tst-stack{display:flex;flex-direction:column;gap:10px}
.tst{--c:#2f6bff;position:relative;overflow:hidden;pointer-events:auto;display:flex;align-items:flex-start;gap:12px;background:#fff;border:1px solid #e6ebf3;border-left:4px solid var(--c);border-radius:12px;padding:14px 38px 16px 14px;box-shadow:0 14px 34px rgba(15,23,42,.16);font-family:inherit}
.tst--success{--c:#16a06a}.tst--error{--c:#e5484d}.tst--warning{--c:#f0a21a}.tst--info{--c:#2f6bff}
.tst__icon{flex:none;width:26px;height:26px;border-radius:50%;display:grid;place-items:center;background:var(--c);color:#fff;font-size:13px;font-weight:800}
.tst__body strong{display:block;font-size:13px;color:#0f1b33;margin-bottom:2px}.tst__body p{margin:0;font-size:12.5px;line-height:1.5;color:#55627a;word-break:break-word}
.tst__close{position:absolute;top:8px;right:10px;border:0;background:none;font-size:20px;line-height:1;color:#98a2b3;cursor:pointer}.tst__close:hover{color:#344054}
.tst__bar{position:absolute;left:0;bottom:0;height:3px;width:100%;background:var(--c);opacity:.35;transform-origin:left;animation:tst-progress linear forwards}
@keyframes tst-progress{from{transform:scaleX(1)}to{transform:scaleX(0)}}
.tst-enter-active,.tst-leave-active{transition:all .28s ease}.tst-enter-from{opacity:0;transform:translateX(40px)}.tst-leave-to{opacity:0;transform:translateX(40px)}.tst-move{transition:transform .28s ease}
</style>
