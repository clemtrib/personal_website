<script setup lang="ts">
import api from '@/api';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';
import WorkExperiencesList from '../components/WorkExperiencesList.vue';
import DeleteModale from '../components/DeleteModale.vue';
import Toast from '../components/Toast.vue';
import { onMounted, ref, computed } from 'vue';
import { CirclePlus } from 'lucide-vue-next';

import { trans as t } from '@/composables/useTrans';
const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('CMS'),
        href: route('dashboard'),
    },
    {
        title: t('Expériences'),
        href: '/dashboard/experiences/list',
    },
];

// État de la modale
const showDeleteModal = ref(false);
const objectIdToDelete = ref<number | null>(null);

const openDeleteModal = (id: number) => {
  objectIdToDelete.value = id;
  showDeleteModal.value = true;
};

const closeDeleteModal = () => {
  showDeleteModal.value = false;
  objectIdToDelete.value = null;
};

// Données des expériences
const page = usePage();
const workExperiences = computed(() => page.props.experiences);

</script>

<template>
  <Toast :flash="page.props.flash" />
  <Head :title="$t('Expériences')" />

  <AppLayout :breadcrumbs="breadcrumbs">
    <!-- Contenu principal -->
    <div class="flex h-auto min-h-[50px] flex-col gap-4 rounded-xl p-4">
      <div class="relative h-full rounded-xl border border-sidebar-border/70 dark:border-sidebar-border overflow-hidden">
        <a :href="route('experiences.create')" class="flex items-center gap-x-3 rounded-lg px-3 py-2 text-sm font-medium hover:bg-accent">
          <component :is="CirclePlus" />
          <span>{{ $t('Ajouter') }}</span>
        </a>
      </div>
    </div>

    <!-- Liste des expériences -->
    <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
      <div class="relative min-h-[100vh] flex-1 rounded-xl border border-sidebar-border/70 dark:border-sidebar-border md:min-h-min">
        <WorkExperiencesList
          :work-experiences="workExperiences"
          @open-delete-modal="openDeleteModal"
        />
      </div>
    </div>

    <!-- Modale de suppression -->
    <DeleteModale
      :show="showDeleteModal"
      :object-id="objectIdToDelete"
      @close="closeDeleteModal"
      action-form="experiences.destroy"
    />
  </AppLayout>
</template>
