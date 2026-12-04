<template>
    <Card title="Категории">
        <el-row>
            <el-col :span="12">
                <el-tree
                    ref="treeIn"
                    class="!bg-green-50"
                    style="max-width: 600px"
                    :data="useCatalog.categoriesTree"
                    show-checkbox
                    check-strictly
                    node-key="id"
                    :props="defaultProps"
                    :default-checked-keys="[...draft.categoriesIn]"
                    @check="onCheckIn"
                />
            </el-col>
            <el-col :span="12">
                <el-tree
                    ref="treeOut"
                    class="!bg-red-50"
                    style="max-width: 600px"
                    :data="useCatalog.categoriesTree"
                    show-checkbox
                    check-strictly
                    node-key="id"
                    :props="defaultProps"
                    :default-checked-keys="[...draft.categoriesOut]"
                    @check="onCheckOut"
                />
            </el-col>
        </el-row>
    </Card>
</template>

<script setup lang="ts">
import {ref, watch} from "vue";
import Card from "./Card.vue";
import {useCatalogStore} from "@Res/catalogStore";

const useCatalog = useCatalogStore()
const props = defineProps({
    draft: {type: Object, required: true},
})

const defaultProps = {
    children: 'children',
    label: 'name',
}

const treeIn = ref()
const treeOut = ref()

watch(
    () => props.draft.categoriesIn,
    (val: number[]) => treeIn.value?.setCheckedKeys([...(val ?? [])]),
)
watch(
    () => props.draft.categoriesOut,
    (val: number[]) => treeOut.value?.setCheckedKeys([...(val ?? [])]),
)

function descendants(node: any): number[] {
    const result: number[] = []
    for (const child of (node.children ?? [])) {
        result.push(child.id)
        result.push(...descendants(child))
    }
    return result
}

function applyCascade(node: any, info: any, key: string) {
    const checked = (info.checkedKeys as number[]).includes(node.id)
    const ids = [node.id, ...descendants(node)]
    const set = new Set((props.draft[key] as number[]).map((id: number) => Number(id)))

    ids.forEach((id: number) => {
        if (checked) set.add(Number(id))
        else set.delete(Number(id))
    })

    const next = Array.from(set)
    const current = props.draft[key] as number[]
    const same = next.length === current.length && next.every((id, i) => id === current[i])

    if (!same) {
        props.draft[key] = next
    }
}

function onCheckIn(node: any, info: any) {
    applyCascade(node, info, 'categoriesIn')
}

function onCheckOut(node: any, info: any) {
    applyCascade(node, info, 'categoriesOut')
}
</script>
