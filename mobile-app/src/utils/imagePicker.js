import { Platform } from 'react-native';
import { check, request, PERMISSIONS, RESULTS } from 'react-native-permissions';
import { launchCamera, launchImageLibrary } from 'react-native-image-picker';

export const getSelectedImage = (response) => {
  if (!response || response.didCancel || response.errorMessage) {
    return null;
  }

  return response.assets?.[0]?.uri ? response.assets[0] : null;
};

// Pastikan runtime permission diberikan sebelum launch (Android 13+)
const ensurePermission = async (source) => {
  if (Platform.OS !== 'android') {
    return true;
  }

  let permission;
  if (source === 'camera') {
    permission = PERMISSIONS.ANDROID.CAMERA;
  } else {
    permission =
      Platform.Version >= 33
        ? PERMISSIONS.ANDROID.READ_MEDIA_IMAGES
        : PERMISSIONS.ANDROID.READ_EXTERNAL_STORAGE;
  }

  const current = await check(permission);
  if (current === RESULTS.GRANTED) {
    return true;
  }

  const result = await request(permission);
  return result === RESULTS.GRANTED;
};

export const pickImage = async (source) => {
  const allowed = await ensurePermission(source);
  if (!allowed) {
    throw new Error(source === 'camera' ? 'Izin kamera ditolak' : 'Izin galeri ditolak');
  }

  const launch = source === 'camera' ? launchCamera : launchImageLibrary;

  return new Promise((resolve, reject) => {
    try {
      launch({ mediaType: 'photo', quality: 1 }, (response) => {
        if (response.errorMessage) {
          reject(new Error(response.errorMessage));
          return;
        }
        resolve(getSelectedImage(response));
      });
    } catch (error) {
      reject(error);
    }
  });
};
