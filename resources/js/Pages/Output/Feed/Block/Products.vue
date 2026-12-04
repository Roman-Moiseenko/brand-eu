<template>
    <Card title="Товары">
        <el-row>
            <el-col :span="12" class="bg-green-50 p-2">
                <div class="flex items-center bg-white rounded-lg p-2">
                    <el-select
                        v-model="inId"
                        filterable
                        remote
                        reserve-keyword
                        clearable
                        placeholder="Введите артикул или название"
                        :remote-method="(query: string) => search(query, true)"
                        :loading="loadingIn"
                        style="width: 320px"
                        @change="(id: any) => add(id, true)"
                    >
                        <el-option
                            v-for="item in inOptions"
                            :key="item.id"
                            :value="item.id"
                            :label="item.name + ' (' + item.code + ')'"
                        />
                    </el-select>

                    <el-tooltip content="Очистить все товары" effect="dark" placement="top-start">
                        <el-button type="danger" plain @click="clear(true)" class="ml-1">
                            <i class="fa-light fa-trash"></i>
                        </el-button>
                    </el-tooltip>
                </div>
                <el-tag
                    v-for="product in draft.productsIn"
                    :key="product.id"
                    type="success"
                    effect="plain"
                    closable
                    @close="remove(product.id, true)"
                >{{ product.code }}</el-tag>
            </el-col>

            <el-col :span="12" class="bg-red-50 p-2">
                <div class="flex items-center bg-white rounded-lg p-2">
                    <el-select
                        v-model="outId"
                        filterable
                        remote
                        reserve-keyword
                        clearable
                        placeholder="Введите артикул или название"
                        :remote-method="(query: string) => search(query, false)"
                        :loading="loadingOut"
                        style="width: 320px"
                        @change="(id: any) => add(id, false)"
                    >
                        <el-option
                            v-for="item in outOptions"
                            :key="item.id"
                            :value="item.id"
                            :label="item.name + ' (' + item.code + ')'"
                        />
                    </el-select>

                    <el-tooltip content="Очистить все товары" effect="dark" placement="top-start">
                        <el-button type="danger" plain @click="clear(false)" class="ml-1">
                            <i class="fa-light fa-trash"></i>
                        </el-button>
                    </el-tooltip>
                </div>
                <el-tag
                    v-for="product in draft.productsOut"
                    :key="product.id"
                    type="danger"
                    effect="plain"
                    closable
                    @close="remove(product.id, false)"
                >{{ product.code }}</el-tag>
            </el-col>
        </el-row>
    </Card>
</template>

<script setup lang="ts">
import {ref} from "vue";
import axios from "axios";
import Card from "./Card.vue";

const props = defineProps({
    draft: {type: Object, required: true},
})

const searchUrl = route('admin.catalog.product.search-add')

const inId = ref(null)
const outId = ref(null)
const inOptions = ref<any[]>([])
const outOptions = ref<any[]>([])
const loadingIn = ref(false)
const loadingOut = ref(false)

function search(query: string, _in: boolean) {
    if (!query) {
        if (_in) inOptions.value = []
        else outOptions.value = []
        return
    }

    if (_in) loadingIn.value = true
    else loadingOut.value = true

    axios.post(searchUrl, {search: query})
        .then(response => {
            const list = Array.isArray(response.data) ? response.data : []
            if (_in) inOptions.value = list
            else outOptions.value = list
        })
        .catch(() => {})
        .finally(() => {
            if (_in) loadingIn.value = false
            else loadingOut.value = false
        })
}

function add(id: any, _in: boolean) {
    if (id === null || id === undefined || id === '') return

    const options = _in ? inOptions.value : outOptions.value
    const item = options.find((o: any) => o.id === id)
    if (!item) return

    const key = _in ? 'productsIn' : 'productsOut'
    const list = props.draft[key] as any[]

    if (!list.some((p: any) => p.id === id)) {
        list.push({id, code: item.code})
    }

    if (_in) inId.value = null
    else outId.value = null
}

function remove(id: number, _in: boolean) {
    const key = _in ? 'productsIn' : 'productsOut'
    const list = props.draft[key] as any[]
    const index = list.findIndex((p: any) => p.id === id)
    if (index !== -1) list.splice(index, 1)
}

function clear(_in: boolean) {
    const key = _in ? 'productsIn' : 'productsOut'
    ;(props.draft[key] as any[]).splice(0)
}
</script>
