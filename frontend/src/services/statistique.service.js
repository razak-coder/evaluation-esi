import api from '../api/axios.config';

class StatistiqueService {
  async getStatistiquesGlobales() {
    try {
      const response = await api.get('/api/statistiques/globales');
      return response.data;
    } catch (error) {
      throw new Error('Erreur lors de la récupération des statistiques globales');
    }
  }

  async getStatistiquesParEnseignant(enseignantId) {
    try {
      const response = await api.get(`/api/statistiques/enseignant/${enseignantId}`);
      return response.data;
    } catch (error) {
      throw new Error('Erreur lors de la récupération des statistiques par enseignant');
    }
  }

  async getStatistiquesParModule(moduleId) {
    try {
      const response = await api.get(`/api/statistiques/module/${moduleId}`);
      return response.data;
    } catch (error) {
      throw new Error('Erreur lors de la récupération des statistiques par module');
    }
  }

  async getEvolutionStatistiques(periode) {
    try {
      const response = await api.get(`/api/statistiques/evolution?periode=${periode}`);
      return response.data;
    } catch (error) {
      throw new Error('Erreur lors de la récupération de l\'évolution des statistiques');
    }
  }
}

export default new StatistiqueService(); 