import { useNavigation } from '@react-navigation/native';
import React from 'react';
import { View, Text, StyleSheet, Image, TouchableOpacity, ScrollView, Linking } from 'react-native';

const UniversityInfo = () => {
  const navigation = useNavigation();

  React.useEffect(() => {
    navigation.setOptions({ headerShown: false });
  }, [navigation]);

  const handleSiakad = () => {
    Linking.openURL('https://utama.widyatama.ac.id/');
  };
  const handleMaps = () => {
    Linking.openURL('https://www.widyatama.ac.id/peta-lokasi/');
  };
  const handleKulon = () => {
    Linking.openURL('https://kuliahonline.widyatama.ac.id/');
  };

  return (
    <ScrollView contentContainerStyle={styles.container}>
      {/* Header */}
      <View style={styles.header}>
        <Image source={require('../assets/images/logo_1.png')} style={styles.logo} />
        <Image source={require('../assets/images/undraw_ilustration_1.png')} style={styles.headerImage} />
      </View>

      <Text style={styles.title}>University Information</Text>
      <Text style={styles.subtitle}>click to go to website information</Text>

      <TouchableOpacity style={styles.menuItem} onPress={handleSiakad}>
        <Text style={styles.menuText}>SIAKAD</Text>
        <Image source={require('../assets/icons/arrow-rg.png')} style={styles.arrowIcon} />
      </TouchableOpacity>

      <TouchableOpacity style={styles.menuItem} onPress={handleMaps}>
        <Text style={styles.menuText}>Where’s Widyatama?</Text>
        <Image source={require('../assets/icons/arrow-rg.png')} style={styles.arrowIcon} />
      </TouchableOpacity>

      <TouchableOpacity style={styles.menuItem} onPress={handleKulon}>
        <Text style={styles.menuText}>Kuliah Online</Text>
        <Image source={require('../assets/icons/arrow-rg.png')} style={styles.arrowIcon} />
      </TouchableOpacity>

      <Text style={styles.footer}>This app created by {'\n'}Ilham Hanzalah Mukti</Text>
    </ScrollView>
  );
};

const styles = StyleSheet.create({
  container: {
    flexGrow: 1,
    alignItems: 'center',
    backgroundColor: '#F9F9F9',
    paddingBottom: 20,
  },
  header: {
    backgroundColor: '#E5E5E5',
    width: '100%',
    borderBottomLeftRadius: 20,
    borderBottomRightRadius: 20,
    alignItems: 'center',
    paddingVertical: 20,
  },
  logo: {
    width: 300,
    height: 70,
    resizeMode: 'contain',
  },
  appName: {
    fontSize: 18,
    fontWeight: 'bold',
    color: '#F39C12',
    marginTop: 5,
  },
  headerImage: {
    width: 200, 
    height: 200, 
    resizeMode: 'contain',
  },
  title: {
    fontSize: 22,
    fontWeight: 'bold',
    color: '#2C3E50',
    marginTop: 20,
  },
  subtitle: {
    fontSize: 14,
    color: '#F39C12',
    marginBottom: 20,
  },
  menuItem: {
    flexDirection: 'row',
    backgroundColor: 'white',
    width: '90%',
    padding: 15,
    borderRadius: 15,
    alignItems: 'center',
    justifyContent: 'space-between',
    marginVertical: 5,

    shadowColor: '#000000',
    shadowOffset: { width: 2, height: 3 },
    shadowOpacity: 0.3,
    shadowRadius: 4,
    elevation: 6,
  },

  menuText: {
    fontSize: 16,
    fontWeight: '600',
    color: '#2C3E50',
  },
  arrowIcon: {
    width: 20,
    height: 20,
    resizeMode: 'contain',
  },
  footer: {
    fontSize: 12,
    color: '#7F8C8D',
    marginTop: 120,
    textAlign: 'center',
  },
});

export default UniversityInfo;
