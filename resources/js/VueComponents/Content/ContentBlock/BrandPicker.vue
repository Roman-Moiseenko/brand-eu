<template>
    <!-- Если бренд уже выбран — показываем превью -->
    <div v-if="brandData" class="selected-brand-wrapper">
        <div class="selected-brand-preview">
            <div class="brand-preview-info">
                <div class="brand-preview-type">Бренд</div>
                <div class="brand-preview-title">«{{ brandData.name }}»</div>
            </div>
            <div class="brand-preview-actions">
                <el-button size="small" type="primary" @click="openDialog">
                    Заменить
                </el-button>
                <el-button size="small" type="danger" plain @click="removeBrand">
                    Удалить
                </el-button>
            </div>
        </div>
    </div>

    <!-- Если бренда нет — кнопка "Выбрать бренд" -->
    <div v-else class="empty-brand-wrapper">
        <el-button type="primary" @click="openDialog" class="select-brand-btn">
            <el-icon class="mr-1"><Plus /></el-icon>
            Выбрать бренд
        </el-button>
    </div>

    <!-- Диалог выбора бренда -->
    <el-dialog
        v-model="dialogVisible"
        title="Выбор бренда"
        width="640px"
        :close-on-click-modal="false"
        class="brand-picker-dialog"
    >
        <div v-loading="!catalogStore.loaded" class="brand-search-layout">
            <div class="search-field">
                <el-input
                    v-model="searchQuery"
                    placeholder="Поиск по названию..."
                    clearable
                >
                    <template #prefix>
                        <el-icon><Search /></el-icon>
                    </template>
                </el-input>
            </div>

            <div class="brand-results">
                <div
                    v-for="item in filteredBrands"
                    :key="item.id"
                    class="brand-result-item"
                    :class="{ selected: selectedBrandId === item.id }"
                    @click="selectBrand(item)"
                >
                    <div class="result-item-name">{{ item.name }}</div>
                    <div class="result-item-check">
                        <el-icon v-if="selectedBrandId === item.id" color="#409eff" :size="20">
                            <Check />
                        </el-icon>
                    </div>
                </div>

                <el-empty
                    v-if="filteredBrands.length === 0"
                    :description="searchQuery ? 'Ничего не найдено' : 'Список пуст'"
                />
            </div>
        </div>

        <template #footer>
            <el-button @click="dialogVisible = false">Отмена</el-button>
            <el-button type="primary" :disabled="!selectedBrandId" @click="confirmSelection">
                Выбрать
            </el-button>
        </template>
    </el-dialog>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'
import { Plus, Search, Check } from '@element-plus/icons-vue'
import { useCatalogStore } from '@Res/catalogStore'

export interface BrandPickerData {
    id: number | null
    name: string | null
    slug?: string | null
    country?: string | null
    tag_line?: string | null
    color?: string | null
}

interface BrandItem {
    id: number
    name: string
    slug?: string | null
    country?: string | null
    tag_line?: string | null
    color?: string | null
}

const props = defineProps<{
    modelValue: BrandPickerData | null
}>()

const emit = defineEmits<{
    (e: 'update:modelValue', value: BrandPickerData | null): void
}>()

const catalogStore = useCatalogStore()

const dialogVisible = ref(false)
const searchQuery = ref('')
const selectedBrandId = ref<number | null>(null)

const brandData = computed<BrandPickerData | null>(() => {
    if (!props.modelValue || !props.modelValue.id) return null
    return props.modelValue
})

const filteredBrands = computed<BrandItem[]>(() => {
    const list: BrandItem[] = (catalogStore.brands || []).map((item: any) => ({
        id: item.id,
        name: item.name,
        slug: item.slug ?? null,
        country: item.country ?? null,
        tag_line: item.tag_line ?? null,
        color: item.color ?? null,
    }))
    const q = searchQuery.value.trim().toLowerCase()
    if (!q) return list
    return list.filter((item) => (item.name || '').toLowerCase().includes(q))
})

function openDialog() {
    if (!catalogStore.loaded) {
        catalogStore.reload()
    }
    selectedBrandId.value = props.modelValue?.id ?? null
    searchQuery.value = ''
    dialogVisible.value = true
}

function selectBrand(item: BrandItem) {
    if (selectedBrandId.value === item.id) {
        selectedBrandId.value = null
    } else {
        selectedBrandId.value = item.id
    }
}

function confirmSelection() {
    if (!selectedBrandId.value) return

    const brand = filteredBrands.value.find((item) => item.id === selectedBrandId.value)
    if (!brand) return

    emit('update:modelValue', {
        id: brand.id,
        name: brand.name,
        slug: brand.slug ?? null,
        country: brand.country ?? null,
        tag_line: brand.tag_line ?? null,
        color: brand.color ?? null,
    })

    dialogVisible.value = false
}

function removeBrand() {
    emit('update:modelValue', null)
}
</script>

<style scoped>
/* Выбранный бренд */
.selected-brand-wrapper {
    margin-bottom: 12px;
}

.selected-brand-preview {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 8px;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    background: #f9fafb;
}

.brand-preview-info {
    flex: 1;
    min-width: 0;
}

.brand-preview-type {
    font-size: 12px;
    color: #6b7280;
}

.brand-preview-title {
    font-weight: 500;
    font-size: 14px;
    color: #1f2937;
    line-height: 1.3;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.brand-preview-actions {
    display: flex;
    gap: 6px;
}

/* Пустое состояние */
.empty-brand-wrapper {
    margin-bottom: 12px;
}

.select-brand-btn {
    width: 100%;
}

/* Диалог */
.brand-picker-dialog :deep(.el-dialog__body) {
    padding: 16px;
}

.brand-search-layout {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.search-field {
    position: sticky;
    top: 0;
    z-index: 1;
}

.brand-results {
    max-height: 320px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 6px;
    min-height: 60px;
}

.brand-result-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 8px 12px;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.15s;
}

.brand-result-item:hover {
    background: #f3f4f6;
    border-color: #d1d5db;
}

.brand-result-item.selected {
    background: #eff6ff;
    border-color: #93c5fd;
    box-shadow: 0 0 0 1px rgba(59, 130, 246, 0.2);
}

.result-item-name {
    font-weight: 500;
    font-size: 13px;
    color: #1f2937;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.result-item-check {
    width: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
}
</style>
