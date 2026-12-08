import { Platform } from 'react-native';
import { check, request } from 'react-native-permissions';
import { getSelectedImage, pickImage } from '../src/utils/imagePicker';
import { launchCamera, launchImageLibrary } from 'react-native-image-picker';

jest.mock('react-native-image-picker', () => ({
  launchCamera: jest.fn(),
  launchImageLibrary: jest.fn(),
}));

jest.mock('react-native-permissions', () => ({
  check: jest.fn(),
  request: jest.fn(),
  PERMISSIONS: {
    ANDROID: {
      CAMERA: 'android.permission.CAMERA',
      READ_MEDIA_IMAGES: 'android.permission.READ_MEDIA_IMAGES',
      READ_EXTERNAL_STORAGE: 'android.permission.READ_EXTERNAL_STORAGE',
    },
  },
  RESULTS: { GRANTED: 'granted', DENIED: 'denied' },
}));

describe('image picker', () => {
  beforeEach(() => {
    jest.clearAllMocks();
    Platform.OS = 'android';
    Object.defineProperty(Platform, 'Version', { value: 33, writable: true });
    // Default: permission sudah granted supaya flow picker berjalan
    check.mockResolvedValue('granted');
    request.mockResolvedValue('granted');
  });

  test('mengembalikan null saat picker dibatalkan', () => {
    expect(getSelectedImage({ didCancel: true })).toBeNull();
  });

  test('mengembalikan null saat assets kosong atau uri tidak tersedia', () => {
    expect(getSelectedImage({ assets: [] })).toBeNull();
    expect(getSelectedImage({ assets: [{ type: 'image/jpeg' }] })).toBeNull();
  });

  test('mengembalikan metadata file untuk upload', async () => {
    const asset = {
      uri: 'file://selected.jpg',
      type: 'image/png',
      fileName: 'selected.png',
    };
    launchImageLibrary.mockImplementation((options, callback) => callback({ assets: [asset] }));

    await expect(pickImage('gallery')).resolves.toEqual(asset);
    expect(launchImageLibrary).toHaveBeenCalledWith(
      { mediaType: 'photo', quality: 1 },
      expect.any(Function),
    );
  });

  test('mendukung kamera', async () => {
    launchCamera.mockImplementation((options, callback) => callback({
      assets: [{ uri: 'file://camera.jpg' }],
    }));

    await expect(pickImage('camera')).resolves.toEqual({ uri: 'file://camera.jpg' });
    expect(launchCamera).toHaveBeenCalled();
  });

  test('meneruskan error picker tanpa dianggap pembatalan', async () => {
    launchCamera.mockImplementation((options, callback) => callback({
      errorMessage: 'Izin kamera ditolak',
    }));

    await expect(pickImage('camera')).rejects.toThrow('Izin kamera ditolak');
  });

  test('request permission kamera granted lalu launchCamera', async () => {
    check.mockResolvedValue('denied');
    request.mockResolvedValue('granted');
    launchCamera.mockImplementation((options, callback) => callback({
      assets: [{ uri: 'file://camera.jpg' }],
    }));

    await expect(pickImage('camera')).resolves.toEqual({ uri: 'file://camera.jpg' });
    expect(request).toHaveBeenCalledWith('android.permission.CAMERA');
    expect(launchCamera).toHaveBeenCalled();
  });

  test('request permission kamera denied → reject tanpa launchCamera', async () => {
    check.mockResolvedValue('denied');
    request.mockResolvedValue('denied');

    await expect(pickImage('camera')).rejects.toThrow('Izin kamera ditolak');
    expect(launchCamera).not.toHaveBeenCalled();
  });

  test('permission galeri denied → reject tanpa launchImageLibrary', async () => {
    check.mockResolvedValue('denied');
    request.mockResolvedValue('denied');

    await expect(pickImage('gallery')).rejects.toThrow('Izin galeri ditolak');
    expect(launchImageLibrary).not.toHaveBeenCalled();
  });

  test('galeri di Android 13 memakai READ_MEDIA_IMAGES', async () => {
    check.mockResolvedValue('granted');
    launchImageLibrary.mockImplementation((options, callback) => callback({
      assets: [{ uri: 'file://galeri.jpg' }],
    }));

    await pickImage('gallery');
    expect(check).toHaveBeenCalledWith('android.permission.READ_MEDIA_IMAGES');
  });
});
