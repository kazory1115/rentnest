import { defineStore } from 'pinia';

export const useCartStore = defineStore('cart', {
  state: () => ({
    items: [],
  }),
  getters: {
    cartTotal: (state) => {
      return state.items.reduce((sum, item) => {
        let itemPrice = item.price;
        if (item.selectedOptions && Array.isArray(item.selectedOptions)) {
          itemPrice += item.selectedOptions.reduce(
            (optionSum, option) => optionSum + option.extra_price,
            0
          );
        }
        return sum + itemPrice * item.quantity;
      }, 0);
    },
    cartCount: (state) => {
      return state.items.reduce((sum, item) => sum + item.quantity, 0);
    },
  },
  actions: {
    addToCart(item, selectedOptions = []) {
      // 為購物車項目生成一個唯一的 ID，考慮到選項
      const itemUniqueId = `${item.id}-${JSON.stringify(selectedOptions.map((opt) => opt.id).sort())}`;

      const existingItem = this.items.find(
        (cartItem) => cartItem.uniqueId === itemUniqueId
      );

      if (existingItem) {
        existingItem.quantity++;
      } else {
        this.items.push({
          ...item,
          uniqueId: itemUniqueId,
          quantity: 1,
          selectedOptions: selectedOptions,
        });
      }
    },
    removeFromCart(uniqueId) {
      this.items = this.items.filter((item) => item.uniqueId !== uniqueId);
    },
    updateQuantity(uniqueId, quantity) {
      const item = this.items.find(
        (cartItem) => cartItem.uniqueId === uniqueId
      );
      if (item) {
        item.quantity = quantity;
        if (item.quantity <= 0) {
          this.removeFromCart(uniqueId);
        }
      }
    },
    clearCart() {
      this.items = [];
    },
  },
});
