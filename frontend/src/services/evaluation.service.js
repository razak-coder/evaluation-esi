import api from '../api/axios';

const EvaluationService = {
  async getEvaluations() {
    try {
      const response = await api.get('/evaluations');
      return response.data;
    } catch (error) {
      throw error.response?.data || { message: 'Erreur lors de la récupération des évaluations' };
    }
  },

  async createEvaluation(evaluationData) {
    try {
      const response = await api.post('/evaluations', evaluationData);
      return response.data;
    } catch (error) {
      throw error.response?.data || { message: 'Erreur lors de la création de l\'évaluation' };
    }
  },

  async getEvaluationById(id) {
    try {
      const response = await api.get(`/evaluations/${id}`);
      return response.data;
    } catch (error) {
      throw error.response?.data || { message: 'Erreur lors de la récupération de l\'évaluation' };
    }
  },

  async getEvaluationsRecues() {
    try {
      const response = await api.get('/evaluations/received');
      return response.data;
    } catch (error) {
      throw error.response?.data || { message: 'Erreur lors de la récupération des évaluations reçues' };
    }
  },

  async getEvaluationsSoumises() {
    try {
      const response = await api.get('/evaluations/submitted');
      return response.data;
    } catch (error) {
      throw error.response?.data || { message: 'Erreur lors de la récupération des évaluations soumises' };
    }
  }
};

export default EvaluationService; 