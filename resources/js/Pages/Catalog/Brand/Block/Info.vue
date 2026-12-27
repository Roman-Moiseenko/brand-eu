<template>
    <el-form label-width="auto">
        <el-row :gutter="10">
            <el-col :span="4">
                <el-tooltip content="Изображение для карточек" placement="top-start" effect="dark">
                    <PhotoDTO model-type="catalog.brand" :entity-id="brand.id" type="image"/>
                </el-tooltip>
            </el-col>
            <el-col :span="6">
                <el-form-item label="Название бренда">
                    <el-input v-model="info.name"/>
                </el-form-item>
                <el-form-item label="Slug">
                    <el-input v-model="info.slug" clearable placeholder="Оставьте пустым для автосоздания"/>
                </el-form-item>
                <el-form-item label="Ссылка на сайт">
                    <el-input v-model="info.url" clearable placeholder="https://"/>
                </el-form-item>
                <el-form-item label="Валюта парсера">
                    <el-select v-model="info.currencyId" clearable placeholder="Валюта">
                        <el-option v-for="item in currencies" :key="item.id" :value="item.id" :label="item.name"/>
                    </el-select>
                </el-form-item>
                <el-form-item label="Скидка к закупу, %">
                    <el-input-number v-model="info.discount" :min="0" :max="100" :step="1"/>
                </el-form-item>
            </el-col>
            <el-col :span="7">
                <el-form-item label="Страна">
                    <el-input v-model="info.country" />
                </el-form-item>
                <el-form-item label="Метка Инфо">
                    <el-input v-model="info.tagLine" />
                </el-form-item>
                <el-form-item label="Описание">
                    <el-input v-model="info.description" type="textarea" :rows="3"/>
                </el-form-item>
            </el-col>
            <el-col :span="7">
                <el-color-picker v-model="info.color" />
                <el-form-item label="Meta-Title">
                    <el-input v-model="info.metaTitle"/>
                </el-form-item>
                <el-form-item label="Meta-Description">
                    <el-input v-model="info.metaDescription" type="textarea" :rows="4"/>
                </el-form-item>
            </el-col>
        </el-row>
        <el-button v-if="hasChanges" type="info" @click="onCancel" style="margin-left: 4px">
            Отмена
        </el-button>
        <el-button v-if="hasChanges" type="success" @click="onSetInfo">
            Сохранить
        </el-button>
    </el-form>
</template>

<script setup>
import {reactive, computed} from "vue";
import {router} from "@inertiajs/vue3";
import PhotoDTO from "@Comp/PhotoDTO.vue";
import {useAccountingStore} from "@Res/accountingStore";

const props = defineProps({
    brand: Object,
    parsers: Array,
})

const accounting = useAccountingStore()
const currencies = computed(() => accounting.currencies)

// --- Исходные данные из пропсов (эталон для отмены) ---
const initialInfo = {
    name: props.brand.name,
    slug: props.brand.slug ?? '',
    url: props.brand.url ?? '',
    currencyId: props.brand.currencyId ?? null,
    discount: props.brand.discount ?? 0,
    description: props.brand.description ?? '',
    color: props.brand.color ?? null,
    country: props.brand.country ?? null,
    tagLine: props.brand.tagLine ?? null,
    metaTitle: props.brand?.meta?.title ?? '',
    metaDescription: props.brand?.meta?.description ?? '',
}

const info = reactive({...initialInfo})

// --- Отслеживание изменений ---
const hasChanges = computed(() => {
    for (const key of Object.keys(initialInfo)) {
        const a = JSON.stringify(info[key])
        const b = JSON.stringify(initialInfo[key])
        if (a !== b) return true
    }
    return false
})

function onCancel() {
    Object.assign(info, {...initialInfo})
}

function onSetInfo() {
    router.visit(
        route('admin.catalog.brand.update', {id: props.brand.id}), {
            method: "put",
            data: {...info},
            onSuccess: page => {
                Object.assign(initialInfo, JSON.parse(JSON.stringify(info)))
            }
        }
    );
}

</script>

<style scoped>

</style>
