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
            <el-tabs v-model="activeTab" @tab-change="onTabChange">
                <el-tab-pane label="Добавили в корзину" name="added">
                    <el-table :data="sortedCartAdds" header-cell-class-name="nordihome-header" style="width: 100%">
                        <el-table-column prop="name" label="Название" show-overflow-tooltip />
                        <el-table-column prop="quantity" label="Кол-во" width="170" align="center" sortable />
                    </el-table>
                </el-tab-pane>

                <el-tab-pane label="Корзина Guest" name="guest">
                    <el-table
                        v-loading="loading"
                        :data="sortedGuest"
                        header-cell-class-name="nordihome-header"
                        style="width: 100%"
                    >
                        <el-table-column prop="name" label="Название" show-overflow-tooltip />
                        <el-table-column prop="quantity" label="Кол-во" width="170" align="center" sortable />
                    </el-table>
                </el-tab-pane>

                <el-tab-pane label="Корзина Client" name="client">
                    <el-table
                        v-loading="loading"
                        :data="sortedClient"
                        header-cell-class-name="nordihome-header"
                        style="width: 100%"
                    >
                        <el-table-column prop="name" label="Название" show-overflow-tooltip />
                        <el-table-column prop="quantity" label="Кол-во" width="170" align="center" sortable />
                    </el-table>
                </el-tab-pane>
            </el-tabs>
        </div>
    </el-config-provider>
</template>

<script lang="ts" setup>
import {computed, ref} from 'vue'
import {Head} from '@inertiajs/vue3'
import ru from 'element-plus/dist/locale/ru.mjs'
import Chart from '@Comp/Analytics/Chart.vue'
import {useCartCarts} from '@Res/composables/useCartCarts'

const props = defineProps({
    report: {type: Object, required: true},
    title: {type: String, default: 'Корзина'},
})

const activeTab = ref('added')

const {guest, client, loading, load} = useCartCarts()

const cartAdds = computed(() => props.report.items ?? [])

const dailyLabels = computed(() => (props.report.daily ?? []).map(i => i.date))
const dailyDatasets = computed(() => [{
    label: 'Добавлено в корзину',
    data: (props.report.daily ?? []).map(i => i.total),
    borderColor: '#134e4a',
    backgroundColor: '#134e4a',
    tension: 0.3,
}])

function sortByQuantity(rows: {name: string, quantity: number}[]) {
    return [...rows].sort((a, b) => b.quantity - a.quantity)
}

const sortedCartAdds = computed(() => sortByQuantity(cartAdds.value))
const sortedGuest = computed(() => sortByQuantity(guest.value))
const sortedClient = computed(() => sortByQuantity(client.value))

function onTabChange(name: string | number) {
    if (name === 'guest' || name === 'client') {
        load()
    }
}
</script>
