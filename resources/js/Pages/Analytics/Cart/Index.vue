<template>
    <Head><title>{{ title }}</title></Head>
    <el-config-provider :locale="ru">
        <div class="flex items-center">
            <h1 class="font-medium text-xl">Корзина</h1>
        </div>

        <div class="mt-4 p-5 bg-white rounded-md shadow-sm">
            <div class="text-sm text-slate-500 mb-3">Добавления в корзину за последние 30 дней</div>
            <Chart type="line" :labels="dailyLabels" :datasets="dailyDatasets" :height="300" />
        </div>

        <div class="mt-4 p-5 bg-white rounded-md shadow-sm">
            <div class="text-sm text-slate-500 mb-3">Товары в корзине</div>
            <el-table :data="products" header-cell-class-name="nordihome-header" style="width: 100%">
                <el-table-column prop="name" label="Товар" show-overflow-tooltip />
                <el-table-column prop="total" label="Всего в корзине" width="170" align="center" />
                <el-table-column prop="cookie" label="Незарегистрированные" width="190" align="center" />
                <el-table-column prop="storage" label="Зарегистрированные" width="180" align="center" />
            </el-table>

            <Pagination
                :current_page="pagination.current_page"
                :per_page="pagination.per_page"
                :total="pagination.total"
            />
        </div>
    </el-config-provider>
</template>

<script lang="ts" setup>
import {computed} from 'vue'
import {Head} from '@inertiajs/vue3'
import ru from 'element-plus/dist/locale/ru.mjs'
import Chart from '@Comp/Analytics/Chart.vue'
import Pagination from '@Comp/Pagination.vue'

const props = defineProps({
    report: {type: Object, required: true},
    title: {type: String, default: 'Корзина'},
})

const products = computed(() => props.report.products?.data ?? [])

const pagination = computed(() => ({
    current_page: props.report.products?.current_page ?? 1,
    per_page: props.report.products?.per_page ?? 15,
    total: props.report.products?.total ?? 0,
}))

const dailyLabels = computed(() => (props.report.daily ?? []).map(i => i.date))
const dailyDatasets = computed(() => [{
    label: 'Добавлено в корзину',
    data: (props.report.daily ?? []).map(i => i.total),
    borderColor: '#134e4a',
    backgroundColor: '#134e4a',
    tension: 0.3,
}])
</script>
