import React from 'react';
import ReactTestRenderer from 'react-test-renderer';
import { TextInput } from 'react-native';
import Toast from 'react-native-toast-message';
import RegisterScreen from '../src/screens/RegisterScreen';
import { apiFetch } from '../src/utils/api';

jest.mock('@react-native-async-storage/async-storage', () => ({
  getItem: jest.fn().mockResolvedValue(null),
  setItem: jest.fn().mockResolvedValue(undefined),
  removeItem: jest.fn().mockResolvedValue(undefined),
  multiRemove: jest.fn().mockResolvedValue(undefined),
}));

jest.mock('@react-navigation/native', () => ({
  useNavigation: () => ({ setOptions: jest.fn() }),
}));

jest.mock('react-native-toast-message', () => ({
  show: jest.fn(),
}));

jest.mock('../src/utils/api', () => ({
  apiFetch: jest.fn(),
}));

const validForm = {
  Username: 'mahasiswa_baru',
  'Email University': 'mahasiswa@test.local',
  Fullname: 'Mahasiswa Baru',
  Password: 'password123',
  'Confirm Password': 'password123',
};

describe('RegisterScreen', () => {
  let navigation;
  let renderer;

  beforeEach(() => {
    jest.clearAllMocks();
    navigation = { navigate: jest.fn() };
    renderer = null;
  });

  afterEach(() => {
    if (renderer) {
      ReactTestRenderer.act(() => renderer.unmount());
    }
  });

  const renderForm = async () => {
    await ReactTestRenderer.act(async () => {
      renderer = ReactTestRenderer.create(<RegisterScreen navigation={navigation} />);
    });
    return renderer;
  };

  const fillForm = (form) => {
    Object.entries(form).forEach(([placeholder, value]) => {
      const input = renderer.root
        .findAllByType(TextInput)
        .find((node) => node.props.placeholder === placeholder);
      ReactTestRenderer.act(() => input.props.onChangeText(value));
    });
  };

  const joinButton = () => renderer.root.findByProps({ accessibilityRole: 'button' });

  test('shows one loading state and sends only one request for rapid taps', async () => {
    let resolveRequest;
    apiFetch.mockImplementation(() => new Promise((resolve) => {
      resolveRequest = resolve;
    }));
    await renderForm();
    fillForm(validForm);

    let firstSubmission;
    let secondSubmission;
    ReactTestRenderer.act(() => {
      firstSubmission = joinButton().props.onPress();
      secondSubmission = joinButton().props.onPress();
    });

    expect(apiFetch).toHaveBeenCalledTimes(1);
    expect(joinButton().props.disabled).toBe(true);
    expect(renderer.root.findByProps({ testID: 'register-loading' })).toBeTruthy();

    await ReactTestRenderer.act(async () => {
      resolveRequest({ ok: false, status: 500, data: { message: 'Server error' } });
      await Promise.all([firstSubmission, secondSubmission]);
    });

    expect(joinButton().props.disabled).toBe(false);
  });

  test('shows a visible error when the server cannot be reached', async () => {
    apiFetch.mockRejectedValue(new Error('Network request failed'));
    await renderForm();
    fillForm(validForm);

    await ReactTestRenderer.act(async () => {
      await joinButton().props.onPress();
    });

    expect(Toast.show).toHaveBeenCalledWith(expect.objectContaining({
      type: 'error',
      text1: 'Registration failed',
      text2: 'Could not reach the server. Check your connection and try again.',
    }));
    expect(navigation.navigate).not.toHaveBeenCalled();
    expect(joinButton().props.disabled).toBe(false);
  });

  test('displays Laravel validation errors beside their fields', async () => {
    apiFetch.mockResolvedValue({
      ok: false,
      status: 422,
      data: {
        message: 'The email has already been taken.',
        errors: { email: ['The email has already been taken.'] },
      },
    });
    await renderForm();
    fillForm(validForm);

    await ReactTestRenderer.act(async () => {
      await joinButton().props.onPress();
    });

    expect(renderer.root.findAll(
      (node) => node.children?.includes('The email has already been taken.'),
    ).length).toBeGreaterThan(0);
    expect(Toast.show).toHaveBeenCalledWith(expect.objectContaining({
      text2: 'The email has already been taken.',
    }));
  });

  test('navigates to login immediately after a successful registration', async () => {
    apiFetch.mockResolvedValue({ ok: true, status: 201, data: { token: 'new-token' } });
    await renderForm();
    fillForm(validForm);

    await ReactTestRenderer.act(async () => {
      await joinButton().props.onPress();
    });

    expect(apiFetch).toHaveBeenCalledWith('/api/register', {
      method: 'POST',
      body: {
        email: validForm['Email University'],
        username: validForm.Username,
        name: validForm.Fullname,
        password: validForm.Password,
        password_confirmation: validForm['Confirm Password'],
      },
    });
    expect(navigation.navigate).toHaveBeenCalledWith('Login');
    expect(Toast.show).toHaveBeenCalledWith(expect.objectContaining({ type: 'success' }));
  });
});
