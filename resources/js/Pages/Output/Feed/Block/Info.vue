<template>
    <el-form label-width="auto">
        <el-row :gutter="10">
            <el-col :span="12">
                <el-form-item label="Название фида">
                    <el-input v-model="draft.name"/>
                </el-form-item>
                <el-form-item label="Название">
                    <el-input v-model="draft.setTitle"/>
                </el-form-item>
            </el-col>
            <el-col :span="12">
                <el-form-item label="Показывать пред.цену">
                    <el-switch v-model="draft.setPreprice"/>
                </el-form-item>
                <el-form-item label="Описание">
                    <el-input v-model="draft.setDescription" type="textarea" :rows="3"/>
                </el-form-item>
            </el-col>
        </el-row>
    </el-form>
</template>

<script setup lang="ts">
defineProps({
    draft: {type: Object, required: true},
})
</script>
