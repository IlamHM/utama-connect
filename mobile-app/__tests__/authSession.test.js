import React from 'react';
import ReactTestRenderer from 'react-test-renderer';
import { Text, TouchableOpacity } from 'react-native';
import { AuthContext, AuthProvider } from '../src/AuthProvider';
import { apiFetch } from '../src/utils/api';

jest.mock('@react-native-async-storage/async-storage', () => ({
  getItem: jest.fn().mockResolvedValue(null),
  setItem: jest.fn().mockResolvedValue(undefined),
  removeItem: jest.fn().mockResolvedValue(undefined),
  multiRemove: jest.fn().mockResolvedValue(undefined),
}));

jest.mock('../src/utils/api', () => ({
  apiFetch: jest.fn(),
  setUnauthorizedHandler: jest.fn(),
}));
const { setUnauthorizedHandler } = require('../src/utils/api');

const AsyncStorage = require('@react-native-async-storage/async-storage');

const SessionHarness = () => {
  const { token, rolesId, userId, logout } = React.useContext(AuthContext);
  return (
    <>
      <Text testID="session">{`${token}|${rolesId}|${userId}`}</Text>
      <TouchableOpacity testID="logout" onPress={logout} />
    </>
  );
};

describe('mobile logout session', () => {
  beforeEach(() => {
    jest.clearAllMocks();
  });

  const renderSession = async () => {
    let renderer;
    await ReactTestRenderer.act(async () => {
      renderer = ReactTestRenderer.create(
        <AuthProvider><SessionHarness /></AuthProvider>,
      );
    });
    return renderer;
  };

  test('revokes the API token and clears the complete local session', async () => {
    apiFetch.mockResolvedValue({ ok: true, data: { message: 'logged out' } });
    const renderer = await renderSession();

    // The harness consumes the provider; invoke its real session methods via a second consumer.
    let session;
    const Controls = () => {
      session = React.useContext(AuthContext);
      return null;
    };
    await ReactTestRenderer.act(async () => {
      renderer.update(<AuthProvider><Controls /><SessionHarness /></AuthProvider>);
    });
    await ReactTestRenderer.act(async () => {
      session.login('secret-token');
      session.setUserRole(2);
      session.setCurrentUserId(12);
    });
    await ReactTestRenderer.act(async () => {
      await session.logout();
    });

    expect(apiFetch).toHaveBeenCalledWith('/api/logout', { token: 'secret-token', method: 'POST' });
    expect(AsyncStorage.multiRemove).toHaveBeenCalledWith([
      '@auth_token', '@auth_profile_picture', '@auth_roles_id', '@auth_user_id',
    ]);
    expect(session.token).toBeNull();
    expect(session.rolesId).toBeNull();
    expect(session.userId).toBeNull();
  });

  test('clears the local session even when the logout request fails', async () => {
    apiFetch.mockRejectedValue(new Error('offline'));
    let session;
    const Controls = () => {
      session = React.useContext(AuthContext);
      return null;
    };
    await ReactTestRenderer.act(async () => {
      ReactTestRenderer.create(<AuthProvider><Controls /></AuthProvider>);
    });
    await ReactTestRenderer.act(async () => session.login('expired-token'));
    await ReactTestRenderer.act(async () => session.logout());

    expect(session.token).toBeNull();
    expect(AsyncStorage.multiRemove).toHaveBeenCalled();
  });

  test('clears the local session when an authenticated request returns 401', async () => {
    let session;
    const Controls = () => {
      session = React.useContext(AuthContext);
      return null;
    };
    await ReactTestRenderer.act(async () => {
      ReactTestRenderer.create(<AuthProvider><Controls /></AuthProvider>);
    });
    await ReactTestRenderer.act(async () => session.login('deleted-account-token'));
    const unauthorizedHandler = setUnauthorizedHandler.mock.calls.at(-1)[0];

    await ReactTestRenderer.act(async () => unauthorizedHandler());

    expect(session.token).toBeNull();
    expect(AsyncStorage.multiRemove).toHaveBeenCalled();
    expect(apiFetch).not.toHaveBeenCalledWith('/api/logout', expect.anything());
  });
});
