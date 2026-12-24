<?php /* Report tabs shown to admins and super admins; assets/js/reports.js fills them. */ ?>
            <div role="tabpanel" class="tab-pane" id="tab-diagnosis">
                <?php echo report_filter('diagnose', 'diagnosis'); ?>
                <?php echo card('Diagnoses by age'); ?>
                    <table id="diagnosis" class="display" style="width:100%">
                        <thead>
                            <tr>
                                <th rowspan="2">Diagnosis</th>
                                <th colspan="4" class="text-center">Omani</th>
                                <th colspan="4" class="text-center">Non-Omani</th>
                                <th rowspan="2">Total</th>
                            </tr>
                            <tr><?php echo str_repeat('<th>0-4</th><th>5-14</th><th>15-59</th><th>60+</th>', 2); ?></tr>
                        </thead>
                    </table>
                </section>
                <?php echo card('Most frequent diagnoses'); ?>
                    <div class="chart-box"><canvas id="diagnosisChart" role="img" aria-label="Most frequent diagnoses, Omani and non-Omani patients. The table above has the numbers."></canvas></div>
                </section>
            </div>

            <div role="tabpanel" class="tab-pane" id="tab-treatment">
                <?php echo report_filter('treatment', 'treatment'); ?>
                <div class="row">
                    <div class="col-md-6">
                        <?php echo card('Treatments'); ?>
                            <table id="treatment" class="display" style="width:100%"><?php echo table_heads(array('Treatment', 'Count')); ?></table>
                        </section>
                    </div>
                    <div class="col-md-6">
                        <?php echo card('Most frequent treatments'); ?>
                            <div class="chart-box"><canvas id="treatmentChart" role="img" aria-label="Most frequent treatments. The table beside it has the numbers."></canvas></div>
                        </section>
                    </div>
                </div>
            </div>

            <div role="tabpanel" class="tab-pane" id="tab-visits">
                <?php echo report_filter('visits', 'visits'); ?>
                <div class="tiles" id="visit-tiles"></div>
                <div class="row">
                    <div class="col-md-4">
                        <?php echo card('Visits by age, sex and nationality'); ?>
                            <table id="visits" class="display" style="width:100%"><?php echo table_heads(array('Category', 'Count')); ?></table>
                        </section>
                    </div>
                    <div class="col-md-8">
                        <?php echo card('Male and female visits by age'); ?>
                            <div class="chart-box"><canvas id="populationPyramidChart" role="img" aria-label="Visits by age, male to the left and female to the right. The table has the numbers."></canvas></div>
                        </section>
                        <?php echo card('Omani and non-Omani visits'); ?>
                            <div class="chart-box"><canvas id="groupedBarChart" role="img" aria-label="Omani and non-Omani visits by sex and age. The table has the numbers."></canvas></div>
                        </section>
                    </div>
                </div>
            </div>
