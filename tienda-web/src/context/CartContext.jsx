import { createContext, useContext, useState, useCallback, useEffect } from 'react';
import * as carritoService from '../services/carritoService';
import { useAuth } from './AuthContext';

const CartContext = createContext(null);

export function CartProvider({ children }) {
  const { usuario } = useAuth();
  const [carrito, setCarrito] = useState({ id_carrito: null, items: [] });
  const [drawerAbierto, setDrawerAbierto] = useState(false);

  const refrescar = useCallback(async () => {
    if (!usuario) {
      setCarrito({ id_carrito: null, items: [] });
      return;
    }
    const data = await carritoService.verCarrito();
    setCarrito(data);
  }, [usuario]);

  useEffect(() => {
    refrescar().catch(() => {});
  }, [refrescar]);

  async function agregarItem(idStock, cantidad) {
    const data = await carritoService.agregarItem(idStock, cantidad);
    setCarrito((prev) => ({ ...prev, items: data.items }));
    setDrawerAbierto(true);
  }

  async function eliminarItem(idDetalle) {
    const data = await carritoService.eliminarItem(idDetalle);
    setCarrito((prev) => ({ ...prev, items: data.items }));
  }

  function vaciarLocal() {
    setCarrito({ id_carrito: null, items: [] });
  }

  function abrirDrawer() {
    setDrawerAbierto(true);
  }

  function cerrarDrawer() {
    setDrawerAbierto(false);
  }

  return (
    <CartContext.Provider
      value={{ carrito, refrescar, agregarItem, eliminarItem, vaciarLocal, drawerAbierto, abrirDrawer, cerrarDrawer }}
    >
      {children}
    </CartContext.Provider>
  );
}

export function useCart() {
  return useContext(CartContext);
}
