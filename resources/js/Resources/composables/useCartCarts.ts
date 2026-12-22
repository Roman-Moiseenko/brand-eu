import { ref } from 'vue'
import api from '@Res/api'
// @ts-ignore
import { route } from 'ziggy-js'

export interface CartTableRow {
    name: string
    quantity: number
}

export interface CartTablesData {
    guest: CartTableRow[]
    client: CartTableRow[]
}

/**
 * Composable для получения действующих корзин отчёта «Корзина».
 *
 * Данные (guest — незарегистрированные, client — зарегистрированные)
 * загружаются одним ajax-запросом при первом открытии соответствующей
 * вкладки и кэшируются на время жизни страницы.
 */
export function useCartCarts() {
    const guest = ref<CartTableRow[]>([])
    const client = ref<CartTableRow[]>([])
    const loading = ref(false)
    const loaded = ref(false)

    async function load(force = false): Promise<CartTablesData> {
        if (!force && loaded.value) {
            return { guest: guest.value, client: client.value }
        }

        loading.value = true
        try {
            const data = await api.get<CartTablesData>(
                route('admin.analytics.cart-tables'),
                undefined,
                { showSuccess: false },
            )

            guest.value = data.guest ?? []
            client.value = data.client ?? []
            loaded.value = true

            return data
        } finally {
            loading.value = false
        }
    }

    return { guest, client, loading, loaded, load }
}
