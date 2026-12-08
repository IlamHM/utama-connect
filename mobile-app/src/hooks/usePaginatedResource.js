import { useCallback, useEffect, useRef, useState } from 'react';
import { apiFetch, buildQuery } from '../utils/api';

export const mergeUniqueItems = (current, incoming, append) => {
  if (!append) {
    return incoming;
  }

  const existingIds = new Set(current.map((item) => item.id));
  return [...current, ...incoming.filter((item) => {
    if (item.id == null || !existingIds.has(item.id)) {
      return true;
    }
    return false;
  })];
};

const defaultAdapter = (payload) => ({
  items: payload?.data ?? [],
  page: payload?.meta?.current_page,
  lastPage: payload?.meta?.last_page,
});

// Paginated stale-while-revalidate list: refresh tetap tampilkan item lama,
// hanya response halaman pertama terbaru yang boleh menggantinya.
const usePaginatedResource = ({ token, endpoint, query = '', adapter = defaultAdapter, onError }) => {
  const [items, setItems] = useState([]);
  const [initialLoading, setInitialLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [revalidating, setRevalidating] = useState(false);
  const [loadingMore, setLoadingMore] = useState(false);

  const itemsRef = useRef([]);
  const pageRef = useRef(1);
  const lastPageRef = useRef(1);
  const queryRef = useRef(query);
  const adapterRef = useRef(adapter);
  const onErrorRef = useRef(onError);
  const generationRef = useRef(0);
  const activeRef = useRef(true);
  const firstLoadRef = useRef(true);
  const firstPagePendingRef = useRef(false);
  const loadingMoreRef = useRef(false);
  const inFlightRef = useRef(new Set());

  queryRef.current = query;
  adapterRef.current = adapter;
  onErrorRef.current = onError;

  useEffect(() => () => {
    activeRef.current = false;
  }, []);

  const updateItems = useCallback((update) => {
    const nextItems = typeof update === 'function' ? update(itemsRef.current) : update;
    itemsRef.current = nextItems;
    setItems(nextItems);
  }, []);

  const loadPage = useCallback(async (targetPage = 1, { append = false, refresh = false, filterQuery } = {}) => {
    const isFirstPage = targetPage === 1 && !append;
    const requestQuery = filterQuery ?? queryRef.current;
    const requestKey = `${requestQuery}|${targetPage}`;

    if (!token || inFlightRef.current.has(requestKey)) {
      if (!token) {
        setInitialLoading(false);
        onErrorRef.current?.('No token found', 'Please log in to fetch data.');
      }
      return;
    }

    if (isFirstPage) {
      generationRef.current += 1;
      firstPagePendingRef.current = true;
      loadingMoreRef.current = false;
      setLoadingMore(false);
      setRefreshing(refresh);
      setRevalidating(!firstLoadRef.current);
    } else {
      loadingMoreRef.current = true;
      setLoadingMore(true);
    }

    const generation = generationRef.current;
    inFlightRef.current.add(requestKey);

    try {
      const pageQuery = buildQuery({ page: targetPage }); // ?page=N
      const extraQuery = requestQuery.replace(/^\?/, '&'); // &sentiment=positive atau ''
      const { ok, data } = await apiFetch(`${endpoint}${pageQuery}${extraQuery}`, { token });
      if (!ok) {
        throw new Error(data?.message || 'There was an issue with fetching the data.');
      }

      if (!activeRef.current || generation !== generationRef.current) {
        return;
      }

      const result = adapterRef.current(data);
      const nextItems = Array.isArray(result.items) ? result.items : [];
      itemsRef.current = mergeUniqueItems(itemsRef.current, nextItems, append);
      pageRef.current = result.page ?? targetPage;
      lastPageRef.current = result.lastPage ?? targetPage;
      firstLoadRef.current = false;
      setItems(itemsRef.current);
    } catch (error) {
      if (activeRef.current && generation === generationRef.current) {
        console.error(`Error fetching ${endpoint}:`, error);
        onErrorRef.current?.(`Error fetching ${endpoint}`, error.message);
      }
    } finally {
      inFlightRef.current.delete(requestKey);
      if (activeRef.current && generation === generationRef.current) {
        if (isFirstPage) {
          firstPagePendingRef.current = false;
          firstLoadRef.current = false;
          setInitialLoading(false);
          setRefreshing(false);
          setRevalidating(false);
        } else {
          loadingMoreRef.current = false;
          setLoadingMore(false);
        }
      }
    }
  }, [endpoint, token]);

  const refresh = useCallback((options = {}) => loadPage(1, { ...options, refresh: true }), [loadPage]);
  const reload = useCallback((options = {}) => loadPage(1, options), [loadPage]);

  const loadMore = useCallback(() => {
    if (firstPagePendingRef.current || loadingMoreRef.current || pageRef.current >= lastPageRef.current) {
      return Promise.resolve();
    }
    return loadPage(pageRef.current + 1, { append: true });
  }, [loadPage]);

  const activate = useCallback(() => {
    activeRef.current = true;
  }, []);
  const deactivate = useCallback(() => {
    activeRef.current = false;
  }, []);

  return {
    items,
    setItems: updateItems,
    initialLoading,
    refreshing,
    revalidating,
    loadingMore,
    refresh,
    reload,
    loadMore,
    activate,
    deactivate,
  };
};

export default usePaginatedResource;
