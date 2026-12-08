import React from 'react';
import ReactTestRenderer from 'react-test-renderer';
import { AuthContext } from '../src/AuthProvider';
import UserProfile from '../src/components/UserProfile';
import { apiFetch } from '../src/utils/api';

jest.mock('@react-native-async-storage/async-storage', () => ({
  getItem: jest.fn().mockResolvedValue(null),
  setItem: jest.fn().mockResolvedValue(undefined),
  removeItem: jest.fn().mockResolvedValue(undefined),
  multiRemove: jest.fn().mockResolvedValue(undefined),
}));

jest.mock('@react-navigation/native', () => ({
  useFocusEffect: (callback) => {
    const { useEffect } = require('react');
    useEffect(callback, [callback]);
  },
  useNavigation: () => ({ navigate: jest.fn(), setOptions: jest.fn() }),
}));

jest.mock('react-native-toast-message', () => ({ show: jest.fn() }));

jest.mock('react-native-vector-icons/Ionicons', () => 'Icon');

jest.mock('../src/utils/api', () => ({
  apiFetch: jest.fn(),
  buildQuery: () => '',
  setUnauthorizedHandler: jest.fn(),
}));

const textContent = (renderer) => {
  const collectText = (node) => {
    if (typeof node === 'string') {
      return node;
    }
    if (Array.isArray(node)) {
      return node.map(collectText).join(' ');
    }
    return collectText(node?.children || []);
  };
  return collectText(renderer.toJSON());
};

describe('UserProfile', () => {
  let renderer;

  afterEach(() => {
    if (renderer) {
      ReactTestRenderer.act(() => renderer.unmount());
    }
    renderer = null;
    jest.clearAllMocks();
  });

  test('renders a new account when profile details and posts are empty', async () => {
    apiFetch.mockImplementation((path) => {
      if (path === '/api/user/profile') {
        return Promise.resolve({
          ok: true,
          status: 200,
          data: {
            success: true,
            data: {
              id: 1,
              name: 'Akun Baru',
              profile: null,
              followers: 0,
              following: 0,
            },
          },
        });
      }

      return Promise.resolve({
        ok: true,
        status: 200,
        data: { success: true, data: { data: [], current_page: 1, last_page: 1 } },
      });
    });

    await ReactTestRenderer.act(async () => {
      renderer = ReactTestRenderer.create(
        <AuthContext.Provider value={{ token: 'token', logout: jest.fn() }}>
          <UserProfile />
        </AuthContext.Provider>,
      );
      await Promise.resolve();
    });

    const content = textContent(renderer);
    expect(content).toContain('Akun Baru');
    expect(content).toContain('No bio yet.');
    expect(content).toContain('No posts yet.');
  });
});
