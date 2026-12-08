import React from 'react';
import ReactTestRenderer from 'react-test-renderer';
import usePaginatedResource, { mergeUniqueItems } from '../src/hooks/usePaginatedResource';
import { apiFetch } from '../src/utils/api';

jest.mock('../src/utils/api', () => ({
  apiFetch: jest.fn(),
  buildQuery: (params) => `?page=${params.page}`,
}));

const deferred = () => {
  let resolve;
  const promise = new Promise((next) => { resolve = next; });
  return { promise, resolve };
};

const page = (items, currentPage = 1, lastPage = 1) => ({
  ok: true,
  data: { data: items, meta: { current_page: currentPage, last_page: lastPage } },
});

describe('paginated resource', () => {
  let resource;
  let renderer;
  const Harness = ({ query = '', onError }) => {
    resource = usePaginatedResource({ token: 'token', endpoint: '/api/feeds', query, onError });
    return null;
  };

  beforeEach(() => {
    jest.clearAllMocks();
    apiFetch.mockResolvedValue(page([]));
  });

  afterEach(() => {
    renderer?.unmount();
    renderer = null;
  });

  test('appends new pages without duplicating an existing id', () => {
    const current = [{ id: 1 }, { id: 2 }];
    expect(mergeUniqueItems(current, [{ id: 2, title: 'updated' }, { id: 3 }], true))
      .toEqual([{ id: 1 }, { id: 2 }, { id: 3 }]);
    expect(mergeUniqueItems(current, [{ id: 2, title: 'updated' }], false))
      .toEqual([{ id: 2, title: 'updated' }]);
  });

  test('keeps old items during revalidation and ignores a stale filter response', async () => {
    const first = deferred();
    const second = deferred();
    apiFetch.mockResolvedValueOnce(page([{ id: 'old' }]));
    apiFetch.mockReturnValueOnce(first.promise).mockReturnValueOnce(second.promise);

    ReactTestRenderer.act(() => {
      renderer = ReactTestRenderer.create(<Harness />);
    });
    await ReactTestRenderer.act(async () => {
      await resource.reload();
    });
    expect(resource.items).toEqual([{ id: 'old' }]);
    expect(resource.initialLoading).toBe(false);

    await ReactTestRenderer.act(async () => {
      resource.reload({ filterQuery: '&search=old' });
      resource.reload({ filterQuery: '&search=new' });
    });
    expect(resource.revalidating).toBe(true);
    expect(resource.items).toEqual([{ id: 'old' }]);

    await ReactTestRenderer.act(async () => {
      second.resolve(page([{ id: 'new' }]));
      await second.promise;
    });
    expect(resource.items).toEqual([{ id: 'new' }]);
    expect(resource.revalidating).toBe(false);

    await ReactTestRenderer.act(async () => {
      first.resolve(page([{ id: 'stale' }]));
      await first.promise;
    });
    expect(resource.items).toEqual([{ id: 'new' }]);
    expect(resource.revalidating).toBe(false);
    expect(apiFetch).toHaveBeenNthCalledWith(2, '/api/feeds?page=1&search=old', { token: 'token' });
    expect(apiFetch).toHaveBeenNthCalledWith(3, '/api/feeds?page=1&search=new', { token: 'token' });
  });

  test('deduplicates in-flight page requests and appends the next page', async () => {
    apiFetch.mockResolvedValueOnce(page([{ id: 1 }], 1, 2));
    const nextPage = deferred();
    apiFetch.mockReturnValueOnce(nextPage.promise);

    ReactTestRenderer.act(() => {
      renderer = ReactTestRenderer.create(<Harness />);
    });
    await ReactTestRenderer.act(async () => {
      await resource.reload();
    });
    let firstRequest;
    let duplicateRequest;
    await ReactTestRenderer.act(async () => {
      firstRequest = resource.loadMore();
      duplicateRequest = resource.loadMore();
    });
    expect(apiFetch).toHaveBeenCalledTimes(2);
    expect(resource.loadingMore).toBe(true);

    await ReactTestRenderer.act(async () => {
      nextPage.resolve(page([{ id: 1 }, { id: 2 }], 2, 2));
      await Promise.all([firstRequest, duplicateRequest]);
    });
    expect(resource.items).toEqual([{ id: 1 }, { id: 2 }]);
    expect(resource.loadingMore).toBe(false);

    await ReactTestRenderer.act(async () => { await resource.loadMore(); });
    expect(apiFetch).toHaveBeenCalledTimes(2);
  });

  test('retains items and clears indicators after a network failure', async () => {
    const onError = jest.fn();
    apiFetch.mockResolvedValueOnce(page([{ id: 1 }], 1, 2));
    ReactTestRenderer.act(() => {
      renderer = ReactTestRenderer.create(<Harness onError={onError} />);
    });
    await ReactTestRenderer.act(async () => {
      await resource.reload();
    });

    apiFetch.mockRejectedValueOnce(new Error('offline'));
    await ReactTestRenderer.act(async () => { await resource.refresh(); });
    expect(resource.items).toEqual([{ id: 1 }]);
    expect(resource.refreshing).toBe(false);
    expect(resource.revalidating).toBe(false);
    expect(onError).toHaveBeenCalled();
  });
});
