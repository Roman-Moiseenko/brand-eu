<template>
    <Head><title>{{ title }}</title></Head>
    <el-config-provider :locale="ru">
        <div class="flex">
            <h1 class="font-medium text-xl">Фид {{ feed.name }}</h1>
            <el-tooltip content="Помощь" placement="bottom-start" effect="dark">
                <el-button circle class="ml-2" @click="showHelp = !showHelp">
                    <i class="fa-light fa-lightbulb-on text-orange-500"></i>
                </el-button>
            </el-tooltip>
        </div>

        <div class="p-5 bg-white rounded-md">
            <FeedInfo :draft="draft"/>

            <HelpBlock v-if="showHelp">
                <p><b>Название</b> магазина для Яндекс и Гугл маркета.</p>
                <p>Если <b>Название и Описание</b> - не заполнены, то берутся из настроек Продавца.</p>
                <p>Остальные <b>Поля</b> будут появляться по мере необходимости.</p>
            </HelpBlock>
        </div>

        <div class="sticky top-0 z-20 flex items-center justify-end gap-2 bg-white/95 backdrop-blur rounded-md shadow-sm px-4 py-2 my-2">
            <el-button type="info" :disabled="!hasChanges || saving" @click="onCancel">
                Отмена
            </el-button>
            <el-button type="success" :disabled="!hasChanges || saving" :loading="saving" @click="onSave">
                Сохранить
            </el-button>
        </div>

        <Price :draft="draft"/>
        <Products :draft="draft"/>
        <Tags :draft="draft"/>
        <Categories :draft="draft"/>
        <Rooms :draft="draft"/>
        <Promotions :draft="draft"/>
        <Groups :draft="draft"/>
    </el-config-provider>
</template>

<script setup lang="ts">
import {computed, reactive, ref} from "vue";
import ru from 'element-plus/dist/locale/ru.mjs'
import {Head, router, usePage} from "@inertiajs/vue3";
import HelpBlock from "@Comp/HelpBlock.vue";
import FeedInfo from "./Block/Info.vue"
import Price from "./Block/Price.vue"
import Products from "./Block/Products.vue"
import Tags from "./Block/Tags.vue"
import Categories from "./Block/Categories.vue"
import Rooms from "./Block/Rooms.vue"
import Promotions from "./Block/Promotions.vue"
import Groups from "./Block/Groups.vue"

const props = defineProps({
    feed: Object,
    title: {
        type: String,
        default: 'Карточка фида',
    },
})

const page = usePage()
const feed = computed(() => page.props.feed as any)
const showHelp = ref(false)
const saving = ref(false)

/**
 * Плоский слепок редактируемых полей фида.
 * Все блоки работают с локальным draft, а на сервер изменения
 * отправляются только по кнопке «Сохранить».
 */
function snapshot(source: any) {
    const s = source ?? {}
    const pick = (v: any): number[] => Array.isArray(v) ? [...v] : []

    return {
        name: s.name ?? '',
        setPreprice: !!s.setPreprice,
        setTitle: s.setTitle ?? '',
        setDescription: s.setDescription ?? '',
        priceMin: s.priceMin ?? null,
        priceMax: s.priceMax ?? null,
        productsIn: (s.productsIn ?? []).map((p: any) => ({id: p.id, code: p.code})),
        productsOut: (s.productsOut ?? []).map((p: any) => ({id: p.id, code: p.code})),
        tagsIn: (s.tagsIn ?? []).map((t: any) => ({id: t.id, name: t.name})),
        tagsOut: (s.tagsOut ?? []).map((t: any) => ({id: t.id, name: t.name})),
        categoriesIn: pick(s.categoriesIn),
        categoriesOut: pick(s.categoriesOut),
        roomsIn: pick(s.roomsIn),
        roomsOut: pick(s.roomsOut),
        promotionsIn: pick(s.promotionsIn),
        promotionsOut: pick(s.promotionsOut),
        groupsIn: pick(s.groupsIn),
        groupsOut: pick(s.groupsOut),
    }
}

let baseline = snapshot(page.props.feed)
const draft = reactive(snapshot(page.props.feed))

const hasChanges = computed(() => JSON.stringify(baseline) !== JSON.stringify(draft))

interface ListField {
    field: string
    in: boolean
    orig: any[]
    draft: any[]
    norm: (x: any) => any
}

function listFields(): ListField[] {
    return [
        {field: 'products', in: true, orig: baseline.productsIn, draft: draft.productsIn, norm: (x: any) => x.id},
        {field: 'products', in: false, orig: baseline.productsOut, draft: draft.productsOut, norm: (x: any) => x.id},
        {field: 'tags', in: true, orig: baseline.tagsIn, draft: draft.tagsIn, norm: (x: any) => x.id},
        {field: 'tags', in: false, orig: baseline.tagsOut, draft: draft.tagsOut, norm: (x: any) => x.id},
        {field: 'categories', in: true, orig: baseline.categoriesIn, draft: draft.categoriesIn, norm: (x: any) => x},
        {field: 'categories', in: false, orig: baseline.categoriesOut, draft: draft.categoriesOut, norm: (x: any) => x},
        {field: 'rooms', in: true, orig: baseline.roomsIn, draft: draft.roomsIn, norm: (x: any) => x},
        {field: 'rooms', in: false, orig: baseline.roomsOut, draft: draft.roomsOut, norm: (x: any) => x},
        {field: 'promotions', in: true, orig: baseline.promotionsIn, draft: draft.promotionsIn, norm: (x: any) => x},
        {field: 'promotions', in: false, orig: baseline.promotionsOut, draft: draft.promotionsOut, norm: (x: any) => x},
        {field: 'groups', in: true, orig: baseline.groupsIn, draft: draft.groupsIn, norm: (x: any) => x},
        {field: 'groups', in: false, orig: baseline.groupsOut, draft: draft.groupsOut, norm: (x: any) => x},
    ]
}

function buildOps(): Record<string, any>[] {
    const ops: Record<string, any>[] = []

    if (
        baseline.name !== draft.name
        || baseline.setPreprice !== draft.setPreprice
        || baseline.setTitle !== draft.setTitle
        || baseline.setDescription !== draft.setDescription
    ) {
        ops.push({
            name: draft.name,
            setPreprice: draft.setPreprice,
            setTitle: draft.setTitle,
            setDescription: draft.setDescription,
        })
    }

    if (
        (baseline.priceMin ?? null) !== (draft.priceMin ?? null)
        || (baseline.priceMax ?? null) !== (draft.priceMax ?? null)
    ) {
        ops.push({
            priceChanged: true,
            priceMin: draft.priceMin ?? null,
            priceMax: draft.priceMax ?? null,
        })
    }

    for (const cfg of listFields()) {
        const origIds = new Set(cfg.orig.map(cfg.norm))
        const draftIds = new Set(cfg.draft.map(cfg.norm))
        const added = [...draftIds].filter((id: any) => !origIds.has(id))
        const removed = [...origIds].filter((id: any) => !draftIds.has(id))

        if (removed.length) ops.push({field: cfg.field, action: 'remove', in: cfg.in, ids: removed})
        if (added.length) ops.push({field: cfg.field, action: 'add', in: cfg.in, ids: added})
    }

    return ops
}

async function onSave() {
    const ops = buildOps()
    if (!ops.length) return

    saving.value = true
    try {
        for (const data of ops) {
            await router.visit(route('admin.output.feed.update', {feed: feed.value.id}), {
                only: ['feed', 'flash'],
                method: 'post',
                data,
                preserveScroll: true,
                preserveState: true,
            })
        }

        baseline = snapshot(page.props.feed)
        Object.assign(draft, snapshot(page.props.feed))
    } catch (e) {
        console.error(e)
    } finally {
        saving.value = false
    }
}

function onCancel() {
    Object.assign(draft, snapshot(baseline))
}
</script>
