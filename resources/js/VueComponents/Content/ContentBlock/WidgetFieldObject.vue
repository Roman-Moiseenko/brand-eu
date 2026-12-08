<template>
    <!-- object с format=image -->
    <div v-if="field.format === 'image'" class="image-object-field w-full">
        <ImagePicker
            :model-value="modelValue || null"
            @update:model-value="onPick"
        />
    </div>

    <!-- object с format=product -->
    <div v-else-if="field.format === 'product'" class="product-object-field w-full">
        <ProductPicker
            :model-value="modelValue || null"
            @update:model-value="onPick"
        />
    </div>

    <!-- object с format=product_group -->
    <div v-else-if="field.format === 'product_group'" class="product-group-field w-full">
        <ProductGroupPicker
            :model-value="modelValue || null"
            @update:model-value="onPick"
        />
        <el-form-item label="Максимум товаров">
            <el-input-number
                :model-value="modelValue?.limit ?? 0"
                @update:model-value="onLimitChange"
                :min="0"
                :disabled="disabled"
                placeholder="Максимум товаров"
            />
        </el-form-item>
    </div>

    <!-- object с format=brand — выбор бренда -->
    <div v-else-if="field.format === 'brand'" class="brand-field w-full">
        <BrandPicker
            :model-value="modelValue || null"
            @update:model-value="onPick"
        />
    </div>

    <!-- object с format=brand_products — выбор бренда + товары по категориям -->
    <div v-else-if="field.format === 'brand_products'" class="brand-products-field w-full">
        <BrandPicker
            :model-value="modelValue || null"
            @update:model-value="onPick"
        />
        <div class="auto-note">Товары бренда по категориям загружаются автоматически</div>
    </div>

    <!-- object с format=category — карточка сущности (категория/группа/акция и т.п.) -->
    <div v-else-if="field.format === 'category'" class="category-field w-full">
        <div class="category-item-layout">
            <div class="category-item-picker">
                <ProductGroupPicker
                    :model-value="modelValue || null"
                    @update:model-value="onCategoryPick"
                />
            </div>
            <div
                v-if="categoryExtraFieldInstances.length > 0"
                class="category-item-extra"
            >
                <WidgetFieldRenderer
                    :fields="categoryExtraFieldInstances"
                    :disabled="disabled"
                    :showSaveButton="false"
                    @save="onCategoryExtraSave"
                />
            </div>
        </div>
    </div>

    <!-- обычный объект — сворачиваемый -->
    <div v-else class="composite-field-wrapper border rounded-lg bg-white shadow-sm w-full">
        <!-- Шапка объекта -->
        <div
            class="flex items-center gap-2 px-3 py-2 cursor-pointer select-none"
            @click="collapsed = !collapsed"
        >
            <el-icon class="text-gray-400" :class="{ 'rotate-90': collapsed }">
                <i :class="collapsed ? 'fa-light fa-chevron-right' : 'fa-light fa-chevron-down'" />
            </el-icon>
            <span class="text-sm font-medium text-gray-600">{{ field.label || field.name }}</span>
        </div>

        <!-- Разворачиваемая часть — поля объекта -->
        <div v-show="!collapsed" class="border-t px-3 py-3">
            <WidgetFieldRenderer
                :fields="nestedFieldInstances"
                :disabled="disabled"
                :showSaveButton="false"
                @save="onNestedSave"
            />
        </div>
    </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import type { WidgetFormFieldData } from '@Res/composables/useContentBlock'
import ImagePicker from './ImagePicker.vue'
import ProductPicker from './ProductPicker.vue'
import ProductGroupPicker from './ProductGroupPicker.vue'
import BrandPicker from './BrandPicker.vue'
import WidgetFieldRenderer from './WidgetFieldRenderer.vue'

const props = defineProps<{
    field: WidgetFormFieldData
    modelValue: any
    disabled?: boolean
}>()

const emit = defineEmits<{
    (e: 'update:modelValue', value: any): void
}>()

const collapsed = ref(true)

/** Стандартные поля карточки сущности — заполняются автоматически из ProductGroupPicker */
const CATEGORY_STANDARD_FIELDS = ['entity_type', 'entity_id', 'title', 'image', 'name', 'url']

/** Построить вложенные поля объекта из текущего значения */
const nestedFieldInstances = computed<WidgetFormFieldData[]>(() => {
    const val = (props.modelValue && typeof props.modelValue === 'object' && !Array.isArray(props.modelValue))
        ? props.modelValue
        : {}
    const nested = props.field.nestedFields || []
    return nested.map(f => ({
        ...f,
        value: val[f.name] !== undefined ? val[f.name] : f.default ?? null,
    }))
})

/**
 * Дополнительные поля карточки сущности — все поля, кроме стандартных
 * (entity_type, entity_id, title, image, name, url). Пользователь добавляет
 * их вручную в схеме (например, description) — рендерятся справа от выбора.
 */
const categoryExtraFieldInstances = computed<WidgetFormFieldData[]>(() =>
    nestedFieldInstances.value.filter(f => !CATEGORY_STANDARD_FIELDS.includes(f.name))
)

/** image / product / product_group — выбор значения */
function onPick(value: any) {
    if (value === null) {
        emit('update:modelValue', null)
    } else {
        emit('update:modelValue', { ...value })
    }
}

/** product_group — ограничение «Максимум товаров» */
function onLimitChange(value: number | null) {
    const current = (props.modelValue && typeof props.modelValue === 'object' && !Array.isArray(props.modelValue))
        ? { ...props.modelValue }
        : { entity_type: null, entity_id: null, title: null }
    current.limit = value ?? 0
    emit('update:modelValue', current)
}

/** category — выбор сущности (сохраняем введённое ранее описание) */
function onCategoryPick(value: any) {
    if (value === null) {
        emit('update:modelValue', null)
        return
    }
    const prev = (props.modelValue && typeof props.modelValue === 'object' && !Array.isArray(props.modelValue))
        ? props.modelValue
        : {}
    emit('update:modelValue', { ...prev, ...value })
}

/** category — сохранение дополнительных полей карточки (не из сущности) */
function onCategoryExtraSave(vals: Record<string, any>) {
    const current = (props.modelValue && typeof props.modelValue === 'object' && !Array.isArray(props.modelValue))
        ? { ...props.modelValue }
        : { entity_type: null, entity_id: null, title: null }
    emit('update:modelValue', { ...current, ...vals })
}

/** Слияние значений вложенных полей объекта */
function onNestedSave(vals: Record<string, any>) {
    emit('update:modelValue', {
        ...(props.modelValue && typeof props.modelValue === 'object' && !Array.isArray(props.modelValue) ? props.modelValue : {}),
        ...vals,
    })
}
</script>

<style scoped>
.rotate-90 {
    transform: rotate(90deg);
}

.auto-note {
    font-size: 12px;
    color: #6b7280;
    background: #f9fafb;
    border: 1px dashed #d1d5db;
    border-radius: 6px;
    padding: 8px 10px;
}

/* Раскладка карточки сущности: выбор слева, описание справа (как у изображения) */
.category-item-layout {
    display: flex;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 16px;
}
.category-item-picker {
    flex: 0 0 auto;
    min-width: 280px;
    max-width: 420px;
}
.category-item-extra {
    flex: 1 1 auto;
    min-width: 220px;
}
.category-item-extra :deep(.el-form-item) {
    display: flex;
    flex-direction: row;
    align-items: flex-start;
    gap: 6px;
    margin-bottom: 0;
}
.category-item-extra :deep(.el-form-item__label) {
    flex: 0 0 auto;
    white-space: nowrap;
    padding: 0;
    text-align: left;
    float: none;
    width: auto;
    line-height: 32px;
}
.category-item-extra :deep(.el-form-item__content) {
    flex: 1 1 auto;
    min-width: 0;
}
</style>
