<template>
    <Card title="Акции">
        <el-row>
            <el-col :span="12" class="bg-green-50 p-2">
                <div v-for="item in useCatalog.promotions" :key="item.id" class="py-1">
                    <el-checkbox
                        :model-value="draft.promotionsIn.includes(item.id)"
                        @change="(checked) => toggle(item.id, checked, true)"
                    >{{ item.name }}</el-checkbox>
                </div>
            </el-col>
            <el-col :span="12" class="bg-red-50 p-2">
                <div v-for="item in useCatalog.promotions" :key="item.id" class="py-1">
                    <el-checkbox
                        :model-value="draft.promotionsOut.includes(item.id)"
                        @change="(checked) => toggle(item.id, checked, false)"
                    >{{ item.name }}</el-checkbox>
                </div>
            </el-col>
        </el-row>
    </Card>
</template>

<script setup lang="ts">
import Card from "./Card.vue";
import {useCatalogStore} from "@Res/catalogStore";

const useCatalog = useCatalogStore()
const props = defineProps({
    draft: {type: Object, required: true},
})

function toggle(id: number, checked: boolean, _in: boolean) {
    const key = _in ? 'promotionsIn' : 'promotionsOut'
    const list = props.draft[key] as number[]
    const index = list.indexOf(id)

    if (checked && index === -1) list.push(id)
    if (!checked && index !== -1) list.splice(index, 1)
}
</script>
