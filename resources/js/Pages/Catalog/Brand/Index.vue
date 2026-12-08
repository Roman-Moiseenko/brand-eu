<template>
    <Head><title>{{ title }}</title></Head>
    <el-config-provider :locale="ru">
        <h1 class="font-medium text-xl">Бренды товаров</h1>
        <div class="flex">
            <el-popover :visible="visible_create" placement="bottom-start" :width="246">
                <template #reference>
                    <el-button type="primary" class="p-4 my-3" @click="visible_create = !visible_create" ref="buttonRef">
                        Добавить бренд
                        <el-icon class="ml-1"><ArrowDown /></el-icon>
                    </el-button>
                </template>
                <el-input v-model="new_brand" placeholder="Бренд" class="mt-1"/>
                <div class="mt-2">
                    <el-button @click="visible_create = false">Отмена</el-button><el-button @click="createButton" type="primary">Создать</el-button>
                </div>
            </el-popover>

            <TableFilter :filter="filter" class="ml-auto" :count="filters.count">
                <el-input v-model="filter.brand" placeholder="Бренд" class="mt-1"/>
            </TableFilter>
        </div>

        <div class="mt-2 p-5 bg-white rounded-md">
            <el-table
                :data="tableData"
                header-cell-class-name="nordihome-header"
                style="width: 100%; cursor: pointer;"
                :row-class-name="classes.TableCompleted"
                @row-click="routeClick"
                v-loading="store.getLoading"
            >
                <el-table-column prop="name" label="Название бренда"/>
                <el-table-column prop="url" label="Ссылка"/>
                <el-table-column prop="quantity" label="Кол-во товаров" />
                <el-table-column prop="parserClass" label="Парсер">
                    <template #default="scope">
                        <Active :active="scope.row.parserClass" />
                    </template>
                </el-table-column>
                <el-table-column label="Действия" align="right">
                    <template #default="scope">
                        <el-button size="small" type="primary" @click.stop="onUp(scope.row)">
                            <i class="fa-light fa-arrow-up"></i>
                        </el-button>
                        <el-button size="small" type="primary" @click.stop="onDown(scope.row)">
                            <i class="fa-light fa-arrow-down"></i>
                        </el-button>
                        <el-button v-if="!scope.row.completed"
                            size="small"
                            type="danger"
                            @click.stop="handleDeleteEntity(scope.row)"
                        >
                            Delete
                        </el-button>
                    </template>
                </el-table-column>
            </el-table>
        </div>

        <pagination
            :current_page="brands.current_page"
            :per_page="brands.per_page"
            :total="brands.total"
        />

    </el-config-provider>
    <DeleteEntityModal name_entity="Бренд" />
</template>
<script lang="ts" setup>
import {inject, reactive, ref, defineProps} from "vue";
import {Head, router} from '@inertiajs/vue3'
import Pagination from '@Comp/Pagination.vue'
import {useStore} from "@Res/store.js"
import TableFilter from '@Comp/TableFilter.vue'
import {func} from '@Res/func.js'
import ru from 'element-plus/dist/locale/ru.mjs'
import Active from '@Comp/Elements/Active.vue'
import {classes} from "@Res/className"
import {useCatalogStore} from "@Res/catalogStore";

const props = defineProps({
    brands: Object,
    title: {
        type: String,
        default: 'Бренды товаров',
    },
    filters: Array,
})
const store = useStore();
const visible_create = ref(false)
const $delete_entity = inject("$delete_entity")
const tableData = ref([...props.brands.data])
const filter = reactive({
    brand: props.filters.brand,

})
const new_brand = ref('')

function handleDeleteEntity(row) {
    $delete_entity.show(route('admin.catalog.brand.destroy', {id: row.id}));
}
function onUp(row) {
    router.visit(route('admin.catalog.brand.up', {id: row.id}), {
        method: "post",
        preserveScroll: true,
        preserveState: false,
    })
}
function onDown(row) {
    router.visit(route('admin.catalog.brand.down', {id: row.id}), {
        method: "post",
        preserveScroll: true,
        preserveState: false,
    })
}
function createButton() {
    router.post(route('admin.catalog.brand.store', {name: new_brand.value}))
    useCatalogStore().reload()
}
function routeClick(row) {
    router.get(route('admin.catalog.brand.show', {id: row.id}))
}
</script>
