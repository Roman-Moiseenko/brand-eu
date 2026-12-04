<template>
    <Card title="Цена">
        <div class="flex flex-wrap gap-4">
            <el-form-item label="Минимальная цена">
                <el-input-number
                    v-model="draft.priceMin"
                    :min="0"
                    :controls="false"
                    placeholder="Не ограничено"
                    style="width: 160px"
                >
                    <template #suffix>
                        <span>₽</span>
                    </template>
                </el-input-number>
            </el-form-item>
            <el-form-item label="Максимальная цена">
                <el-input-number
                    v-model="draft.priceMax"
                    :min="0"
                    :controls="false"
                    placeholder="Не ограничено"
                    style="width: 160px"
                >
                    <template #suffix>
                        <span>₽</span>
                    </template>
                </el-input-number>
            </el-form-item>
        </div>
    </Card>
</template>

<script setup lang="ts">
import Card from "./Card.vue";

defineProps({
    draft: {type: Object, required: true},
})
</script>
