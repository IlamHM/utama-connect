import React from 'react';
import { View, ScrollView, Text, TextInput, Button, StyleSheet } from 'react-native';
import Comment from '../components/Comment';

const CommentScreen = () => {
  const comments = [
    {
      author: 'Jennie',
      text: 'This is a comment on the feed post.',
      time: '41 Hours Ago',
    },
    {
      author: 'Juan',
      text: 'Another comment on the feed post.',
      time: '2 Days Ago',
    },
  ];

  return (
    <ScrollView style={styles.container}>
      <Text style={styles.title}>Comments</Text>
      {comments.map((comment, index) => (
        <Comment key={index} comment={comment} />
      ))}
      <TextInput style={styles.input} placeholder="Type your comment..." />
      <Button title="Post Comment" onPress={() => {}} />
    </ScrollView>
  );
};

const styles = StyleSheet.create({
  container: {
    padding: 20,
  },
  title: {
    fontSize: 24,
    fontWeight: 'bold',
    marginBottom: 20,
  },
  input: {
    height: 40,
    borderColor: 'gray',
    borderWidth: 1,
    marginBottom: 10,
    paddingHorizontal: 10,
  },
});

export default CommentScreen;